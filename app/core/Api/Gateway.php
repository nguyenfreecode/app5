<?php
declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Auth;
use App\Core\Net;
use App\Core\Report\Report;
use App\Core\Repo;

/** Cong API (sys_api): xac thuc key/token, phan quyen theo nguoi dung gan voi key, gioi han tan suat, ghi nhat ky. */
final class Gateway
{
    private static array $set = [];

    public static function setting(string $k, string $d = ''): string
    {
        if (!self::$set) {
            foreach (Repo::all('SELECT setting_key, setting_value FROM sys_api_settings') as $r) {
                self::$set[$r['setting_key']] = (string) $r['setting_value'];
            }
        }
        return self::$set[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO sys_api_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$set[$k] = $v;
    }

    /** @return array{0:string,1:string,2:string} [khoa day du (chi hien 1 lan), tien to, hash] */
    public static function newKey(): array
    {
        $k = 'ak_' . bin2hex(random_bytes(20));
        return [$k, substr($k, 0, 8), hash('sha256', $k)];
    }

    /** Xac thuc yeu cau; tra ve [keyRow, via]. Nem ApiError neu that bai. */
    public static function authenticate(): array
    {
        if (self::setting('enabled', '1') !== '1') {
            throw new ApiError(503, 'service_disabled');
        }
        $h = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        $raw = '';
        if (preg_match('/^Bearer\s+(\S{16,200})$/i', $h, $m)) {
            $raw = $m[1];
        } elseif (!empty($_SERVER['HTTP_X_API_KEY'])) {
            $raw = trim((string) $_SERVER['HTTP_X_API_KEY']);
        }
        if ($raw === '' || strlen($raw) > 200) {
            throw new ApiError(401, 'missing_credentials');
        }
        $hash = hash('sha256', $raw);
        $now = date('Y-m-d H:i:s');
        $via = 'key';
        $key = Repo::one('SELECT * FROM sys_api_keys WHERE key_hash = ? AND deleted_at IS NULL', [$hash]);
        if (!$key) {
            $tk = Repo::one('SELECT * FROM sys_api_tokens WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > ?', [$hash, $now]);
            $key = $tk ? Repo::one('SELECT * FROM sys_api_keys WHERE id = ? AND deleted_at IS NULL', [$tk['key_id']]) : null;
            $via = 'token';
        }
        if (!$key) {
            throw new ApiError(401, 'invalid_credentials');
        }
        if (!(int) $key['enabled'] || ($key['expires_at'] && $key['expires_at'] < $now)) {
            throw new ApiError(401, 'key_inactive', (int) $key['id']);
        }
        $ip = Auth::clientIp();
        if ($key['ip_allow'] && !Net::anyCidr($ip, (string) $key['ip_allow'])) {
            throw new ApiError(403, 'ip_not_allowed', (int) $key['id']);
        }
        if (!di('auth')->actAs((int) $key['user_id'])) {
            throw new ApiError(403, 'user_inactive', (int) $key['id']);
        }
        // gioi han tan suat & han muc ngay (dem tu nhat ky)
        $rate = (int) $key['rate_per_min'];
        if ($rate > 0 && (int) Repo::val('SELECT COUNT(*) FROM sys_api_logs WHERE key_id = ? AND created_at > ?', [$key['id'], date('Y-m-d H:i:s', time() - 60)]) >= $rate) {
            throw new ApiError(429, 'rate_limited', (int) $key['id'], 60);
        }
        $q = (int) $key['quota_per_day'];
        if ($q > 0 && (int) Repo::val('SELECT COUNT(*) FROM sys_api_logs WHERE key_id = ? AND created_at >= ?', [$key['id'], date('Y-m-d 00:00:00')]) >= $q) {
            throw new ApiError(429, 'quota_exceeded', (int) $key['id'], 3600);
        }
        return [$key, $via];
    }

    public static function issueToken(array $key): array
    {
        $ttl = max(60, (int) self::setting('token_ttl', '3600'));
        $tok = 'at_' . bin2hex(random_bytes(24));
        $exp = date('Y-m-d H:i:s', time() + $ttl);
        Repo::exec('INSERT INTO sys_api_tokens (key_id, token_hash, expires_at, created_at) VALUES (?,?,?,?)', [$key['id'], hash('sha256', $tok), $exp, date('Y-m-d H:i:s')]);
        return ['access_token' => $tok, 'token_type' => 'Bearer', 'expires_in' => $ttl];
    }

    public static function apiAllowed(array $key, array $api): bool
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $key['api_ids'])));
        return !$ids || in_array((int) $api['id'], $ids, true);
    }

    public static function api(string $version, string $code): ?array
    {
        return Repo::one('SELECT * FROM sys_api_apis WHERE version = ? AND code = ? AND deleted_at IS NULL', [$version, $code]);
    }

    /** Truy van du lieu cua mot API theo quyen nguoi dung cua key. @return array{data:array,meta:array} */
    public static function query(array $api, array $q): array
    {
        $ds = (string) $api['dataset'];
        $def = Report::datasets()[$ds] ?? null;
        if (!$def || !Report::dsAllowed($ds)) {
            throw new ApiError(403, 'forbidden');
        }
        $all = array_keys($def['fields']);
        $allowed = array_values(array_filter(array_map('trim', explode(',', (string) $api['allowed_fields']))));
        $allowed = $allowed ? array_values(array_intersect($all, $allowed)) : $all;
        $cols = $allowed;
        if (!empty($q['fields'])) {
            $want = array_values(array_intersect($allowed, array_map('trim', explode(',', (string) $q['fields']))));
            if (!$want) {
                throw new ApiError(400, 'bad_fields');
            }
            $cols = $want;
        }
        $size = max(1, min((int) $api['max_page_size'], (int) ($q['size'] ?? 20)));
        $page = max(1, (int) ($q['page'] ?? 1));
        $limit = min(5000, $page * $size);
        $sort = (string) ($q['sort'] ?? '');
        $dir = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $sort = ltrim($sort, '-');
        $order = in_array($sort, $cols, true) ? ['field' => $sort, 'dir' => $dir] : ['field' => '', 'dir' => 'asc'];
        $filters = [];
        foreach ((array) ($q['filter'] ?? []) as $f => $v) {
            if (in_array($f, $cols, true) && is_scalar($v) && $v !== '') {
                $filters[] = ['field' => $f, 'op' => 'eq', 'v1' => (string) $v, 'v2' => '', 'ask' => 0];
            }
        }
        $d = ['columns' => $cols, 'group' => [], 'aggs' => [], 'chart' => 'none', 'order' => $order, 'filters' => $filters];
        $res = Report::run(['id' => 0, 'dataset' => $ds, 'definition' => json_encode($d), 'cache_ttl' => 0, 'updated_at' => '', 'created_at' => ''], [], (int) di('auth')->id(), $limit, true);
        $rows = array_slice($res['rows'], ($page - 1) * $size, $size);
        $out = [];
        foreach ($rows as $r) {
            $o = [];
            foreach ($cols as $i => $c) {
                $o[$c] = $r[$i] ?? null;
            }
            $out[] = $o;
        }
        return ['data' => $out, 'meta' => ['page' => $page, 'size' => $size, 'count' => count($out), 'has_more' => $res['truncated'] || count($res['rows']) > $page * $size]];
    }

    public static function log(?array $key, ?int $apiId, string $path, int $status, int $ms, int $bytes, ?string $err = null, ?int $keyId = null): void
    {
        try {
            Repo::exec('INSERT INTO sys_api_logs (key_id, api_id, method, path, status, ms, bytes, ip, error, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$key['id'] ?? $keyId, $apiId, mb_substr((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'), 0, 8), mb_substr($path, 0, 200), $status, $ms, $bytes, Auth::clientIp(), $err ? mb_substr($err, 0, 200) : null, date('Y-m-d H:i:s')]);
            if ($key) {
                Repo::exec('UPDATE sys_api_keys SET last_used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $key['id']]);
            }
        } catch (\Throwable $e) {
        }
    }

    public static function purge(array $p = []): void
    {
        $d = max(1, (int) self::setting('log_days', '90'));
        Repo::exec('DELETE FROM sys_api_logs WHERE created_at < ?', [date('Y-m-d H:i:s', time() - $d * 86400)]);
        Repo::exec('DELETE FROM sys_api_tokens WHERE expires_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}
