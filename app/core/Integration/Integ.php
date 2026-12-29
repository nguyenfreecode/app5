<?php
declare(strict_types=1);

namespace App\Core\Integration;

use App\Core\Logger;
use App\Core\Notify;
use App\Core\Report\Report;
use App\Core\Repo;
use App\Core\Secret;

/** Tich hop he thong ngoai (sys_integration): ket noi REST, dong bo day (push) / keo (pull), lich su, tu dong thu lai theo backoff. */
final class Integ
{
    public const MAX_BODY = 4194304;
    private static array $set = [];

    public static function setting(string $k, string $d = ''): string
    {
        if (!self::$set) {
            foreach (Repo::all('SELECT setting_key, setting_value FROM sys_integration_settings') as $r) {
                self::$set[$r['setting_key']] = (string) $r['setting_value'];
            }
        }
        return self::$set[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO sys_integration_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$set[$k] = $v;
    }

    /** Chi http/https; chan dia chi metadata/link-local (mang noi bo van duoc phep: tich hop thuong la he thong noi bo). */
    public static function checkUrl(string $url): void
    {
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            throw new \RuntimeException('int.err.url');
        }
        $host = $p['host'];
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : (string) @gethostbyname($host);
        if (preg_match('/^(169\.254\.|0\.0\.0\.0|fe80:)/i', $ip)) {
            throw new \RuntimeException('int.err.url');
        }
    }

    public static function errText(\Throwable $e): string
    {
        if (preg_match('/^(int\.err\.[a-z_]+)(?:: (.*))?$/s', $e->getMessage(), $m)) {
            return t($m[1]) . (isset($m[2]) && $m[2] !== '' ? ' (' . $m[2] . ')' : '');
        }
        return mb_substr($e->getMessage(), 0, 300);
    }

    public static function connection(int $id): ?array
    {
        return Repo::one('SELECT * FROM sys_integration_connections WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    /** @return array{code:int,body:string,json:mixed} */
    public static function request(array $conn, string $method, string $path, ?array $body = null, array $query = []): array
    {
        if (!$conn['enabled']) {
            throw new \RuntimeException('int.err.disabled');
        }
        $url = rtrim((string) $conn['base_url'], '/') . '/' . ltrim($path, '/');
        if ($query) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }
        self::checkUrl($url);
        $h = ['Accept: application/json', 'User-Agent: app5-integration/1.0'];
        $secret = Secret::decrypt($conn['secret_enc']);
        switch ($conn['auth_type']) {
            case 'basic': $h[] = 'Authorization: Basic ' . base64_encode($conn['auth_user'] . ':' . $secret); break;
            case 'bearer': $h[] = 'Authorization: Bearer ' . $secret; break;
            case 'apikey': $h[] = ($conn['api_key_header'] ?: 'X-API-Key') . ': ' . $secret; break;
        }
        foreach (preg_split('/\R/', (string) $conn['headers']) as $ln) {
            if (preg_match('/^([A-Za-z0-9-]{1,40}):\s*(.{0,200})$/', trim($ln), $m) && !preg_match('/^(host|content-length|authorization)$/i', $m[1])) {
                $h[] = $m[1] . ': ' . $m[2];
            }
        }
        $json = null;
        if ($body !== null) {
            $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $h[] = 'Content-Type: application/json';
        }
        $timeout = max(3, min(300, (int) $conn['timeout_s']));
        $verify = (bool) $conn['verify_ssl'];
        $buf = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => $verify, CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$buf) {
                $buf .= $d;
                return strlen($buf) > self::MAX_BODY ? 0 : strlen($d);
            }]);
        if ($json !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($code === 0) {
            throw new \RuntimeException('int.err.connect: ' . mb_substr($err, 0, 150));
        }
        if ($code >= 400) {
            throw new IntegHttpError($code, 'HTTP ' . $code . ': ' . mb_substr(trim(strip_tags($buf)), 0, 150));
        }
        return ['code' => $code, 'body' => $buf, 'json' => json_decode($buf, true)];
    }

    public static function test(array $conn): array
    {
        $t0 = microtime(true);
        try {
            $r = self::request($conn, 'GET', '');
            $ok = true;
            $msg = 'HTTP ' . $r['code'];
        } catch (IntegHttpError $e) {
            // may chu tra loi (vd 404 o duong dan goc) = ket noi duoc
            $ok = $e->http < 500 && $e->http !== 401 && $e->http !== 403;
            $msg = $e->getMessage();
        } catch (\Throwable $e) {
            $ok = false;
            $msg = self::errText($e);
        }
        $msg = mb_substr($msg . ' (' . (int) round((microtime(true) - $t0) * 1000) . ' ms)', 0, 280);
        Repo::exec('UPDATE sys_integration_connections SET last_test_at = ?, last_test_ok = ?, last_test_msg = ? WHERE id = ?', [date('Y-m-d H:i:s'), $ok ? 1 : 0, $msg, $conn['id']]);
        return [$ok, $msg];
    }

    /** Danh sach nguon du lieu (Report) cho phep dong bo. */
    public static function mappingOf(array $job): array
    {
        $m = [];
        foreach (preg_split('/\R/', (string) $job['mapping']) as $ln) {
            if (preg_match('/^\s*([a-z][a-z0-9_]*)\s*[:=]\s*([A-Za-z0-9_.-]{1,60})\s*$/', $ln, $x)) {
                $m[$x[1]] = $x[2];
            }
        }
        return $m;
    }

    private static function nextRun(array $job): ?string
    {
        return (int) $job['interval_minutes'] > 0 ? date('Y-m-d H:i:s', time() + (int) $job['interval_minutes'] * 60) : null;
    }

    /** Chay 1 job. $trigger: schedule|manual|retry. $parent: id lan chay goc khi thu lai. @return int run id */
    public static function run(array $job, string $trigger = 'manual', int $attempt = 1, ?int $parent = null, ?int $uid = null): int
    {
        $now = date('Y-m-d H:i:s');
        $runId = Repo::insert('sys_integration_runs', ['job_id' => $job['id'], 'parent_id' => $parent, 'trigger_type' => $trigger, 'attempt' => $attempt, 'user_id' => $uid, 'started_at' => $now, 'status' => 'running'], false);
        $t0 = microtime(true);
        $records = 0;
        $code = null;
        $err = null;
        try {
            $conn = self::connection((int) $job['connection_id']);
            if (!$conn) {
                throw new \RuntimeException('int.err.no_conn');
            }
            if ($job['direction'] === 'push') {
                [$records, $code] = self::push($job, $conn);
            } else {
                [$records, $code] = self::pull($job, $conn, $runId);
            }
        } catch (\Throwable $e) {
            $err = self::errText($e);
            $code = $e instanceof IntegHttpError ? $e->http : null;
            error_log('[sys_integration] job ' . $job['code'] . ': ' . $err);
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);
        $status = 'ok';
        $retryAt = null;
        if ($err !== null) {
            $max = (int) $job['max_retries'];
            // loi 4xx (tru 408/429) la loi cau hinh/du lieu: khong thu lai
            $retryable = $code === null || $code >= 500 || in_array($code, [408, 429], true);
            if ($retryable && $attempt <= $max) {
                $status = 'retry';
                $retryAt = date('Y-m-d H:i:s', time() + (int) $job['retry_minutes'] * 60 * (2 ** ($attempt - 1)));
            } else {
                $status = 'failed';
            }
        }
        Repo::exec('UPDATE sys_integration_runs SET status = ?, records = ?, http_code = ?, duration_ms = ?, error = ?, next_retry_at = ?, finished_at = ? WHERE id = ?',
            [$status, $records, $code, $ms, $err !== null ? mb_substr($err, 0, 500) : null, $retryAt, date('Y-m-d H:i:s'), $runId]);
        Repo::exec('UPDATE sys_integration_jobs SET last_run_at = ?, last_status = ?, next_run_at = ? WHERE id = ?',
            [$now, $status === 'ok' ? 'ok' : ($status === 'retry' ? 'retry' : 'failed'), $trigger === 'retry' ? $job['next_run_at'] : self::nextRun($job), $job['id']]);
        if ($status === 'failed') {
            self::alert($job, (string) $err);
        }
        return $runId;
    }

    private static function alert(array $job, string $err): void
    {
        try {
            $ids = array_map('intval', array_column(Repo::all("SELECT DISTINCT ur.user_id FROM sys_acl_user_roles ur JOIN sys_acl_roles r ON r.id = ur.role_id WHERE r.code = 'SUPER_ADMIN'"), 'user_id')) ?: [1];
            Notify::event($ids, 'int.alert', ['job' => $job['name'], 'err' => mb_substr($err, 0, 120)]);
        } catch (\Throwable $e) {
        }
    }

    /** Day du lieu tu nguon bao cao (theo quyen cua nguoi duoc chon) sang he thong ngoai theo lo. @return array{0:int,1:?int} */
    private static function push(array $job, array $conn): array
    {
        if (!$job['dataset'] || !$job['run_as']) {
            throw new \RuntimeException('int.err.job_cfg');
        }
        $map = self::mappingOf($job);
        $uid = (int) $job['run_as'];
        $ds = Report::datasets()[$job['dataset']] ?? null;
        if (!$ds) {
            throw new \RuntimeException('int.err.dataset');
        }
        $cols = $map ? array_keys(array_filter($map, fn($k) => isset($ds['fields'][$k]), ARRAY_FILTER_USE_KEY)) : array_slice(array_keys($ds['fields']), 0, 8);
        if (!$cols) {
            throw new \RuntimeException('int.err.job_cfg');
        }
        $def = ['columns' => $cols, 'group' => [], 'aggs' => [], 'chart' => 'none', 'order' => ['field' => $cols[0], 'dir' => 'asc'], 'filters' => []];
        $max = max(1, (int) self::setting('max_rows', '5000'));
        $res = di('auth')->withUser($uid, function () use ($job, $def, $uid, $max) {
            if (!Report::dsAllowed((string) $job['dataset'])) {
                throw new \RuntimeException('int.err.denied');
            }
            return Report::run(['id' => 0, 'dataset' => $job['dataset'], 'definition' => json_encode($def), 'cache_ttl' => 0, 'updated_at' => '', 'created_at' => ''], [], $uid, $max, true);
        });
        $rows = $res['rows'];
        $items = [];
        foreach ($rows as $r) {
            $o = [];
            foreach ($cols as $i => $c) {
                $o[$map[$c] ?? $c] = $r[$i] ?? null;
            }
            $items[] = $o;
        }
        $code = null;
        $batch = max(1, min(1000, (int) $job['batch_size']));
        foreach (array_chunk($items, $batch) as $chunk) {
            $r = self::request($conn, $job['http_method'] === 'GET' ? 'POST' : $job['http_method'], (string) $job['path'], ['source' => 'app5', 'job' => $job['code'], 'dataset' => $job['dataset'], 'items' => $chunk]);
            $code = $r['code'];
        }
        return [count($items), $code];
    }

    /** Keo du lieu (mang JSON) tu he thong ngoai vao bang trung gian sys_integration_inbox (khong ghi truc tiep vao nghiep vu). */
    private static function pull(array $job, array $conn, int $runId): array
    {
        $r = self::request($conn, 'GET', (string) $job['path']);
        $j = $r['json'];
        if (is_array($j) && !array_is_list($j)) {
            $j = $j['items'] ?? $j['data'] ?? $j['results'] ?? null;
        }
        if (!is_array($j)) {
            throw new \RuntimeException('int.err.bad_json');
        }
        $n = 0;
        $idf = (string) ($job['id_field'] ?: 'id');
        foreach (array_slice($j, 0, (int) self::setting('max_rows', '5000')) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $ext = (string) ($it[$idf] ?? md5(json_encode($it)));
            $p = json_encode($it, JSON_UNESCAPED_UNICODE);
            $exists = Repo::val('SELECT id FROM sys_integration_inbox WHERE job_id = ? AND ext_id = ?', [$job['id'], mb_substr($ext, 0, 100)]);
            if ($exists) {
                Repo::exec("UPDATE sys_integration_inbox SET payload = ?, run_id = ?, updated_at = ?, status = IF(payload = ?, status, 'new') WHERE id = ?", [$p, $runId, date('Y-m-d H:i:s'), $p, $exists]);
            } else {
                Repo::exec('INSERT INTO sys_integration_inbox (job_id, run_id, ext_id, payload, created_at) VALUES (?,?,?,?,?)', [$job['id'], $runId, mb_substr($ext, 0, 100), $p, date('Y-m-d H:i:s')]);
            }
            $n++;
        }
        return [$n, $r['code']];
    }

    /** Cron: chay cac job den han + cac lan thu lai den han. @return string tom tat */
    public static function tick(): string
    {
        if (self::setting('enabled', '1') !== '1') {
            return 'disabled';
        }
        $now = date('Y-m-d H:i:s');
        $n = 0;
        foreach (Repo::all("SELECT r.* FROM sys_integration_runs r WHERE r.status = 'retry' AND r.next_retry_at <= ? ORDER BY r.id LIMIT 20", [$now]) as $r) {
            // danh dau da xu ly lan thu lai nay de khong chay trung
            if (Repo::affected("UPDATE sys_integration_runs SET status = 'error' WHERE id = ? AND status = 'retry'", [$r['id']]) < 1) {
                continue;
            }
            $job = Repo::one('SELECT * FROM sys_integration_jobs WHERE id = ? AND deleted_at IS NULL AND enabled = 1', [$r['job_id']]);
            if ($job) {
                self::run($job, 'retry', (int) $r['attempt'] + 1, (int) ($r['parent_id'] ?: $r['id']));
                $n++;
            }
        }
        foreach (Repo::all('SELECT * FROM sys_integration_jobs WHERE deleted_at IS NULL AND enabled = 1 AND interval_minutes > 0 AND (next_run_at IS NULL OR next_run_at <= ?) ORDER BY id LIMIT 20', [$now]) as $job) {
            if (Repo::affected('UPDATE sys_integration_jobs SET next_run_at = ? WHERE id = ? AND (next_run_at IS NULL OR next_run_at <= ?)', [self::nextRun($job), $job['id'], $now]) < 1) {
                continue;
            }
            self::run($job, 'schedule');
            $n++;
        }
        return $n . ' job(s)';
    }

    public static function purge(): void
    {
        $d = max(1, (int) self::setting('history_days', '90'));
        Repo::exec('DELETE FROM sys_integration_runs WHERE started_at < ?', [date('Y-m-d H:i:s', time() - $d * 86400)]);
        Repo::exec("DELETE FROM sys_integration_inbox WHERE status <> 'new' AND created_at < ?", [date('Y-m-d H:i:s', time() - $d * 86400)]);
    }
}
