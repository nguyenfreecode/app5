<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\Cache;

/**
 * Cau hinh tap trung (sys_config). Thu tu uu tien: nguoi dung > chi nhanh > cong ty > he thong > mac dinh cua tham so.
 * Gia tri bi khoa (is_locked) o cap cao hon thi cap duoi khong ghi de duoc.
 *
 * Module nghiep vu:  $n = (int) \App\Core\Config::get('bsn001.max_rows', '100');
 * Ham get() khong bao gio nem loi: thieu bang / tham so thi tra ve $fallback.
 */
final class Config
{
    private static ?array $params = null;
    private static ?array $shared = null;
    private static array $userValues = [];
    private static array $chains = [];

    public static function flush(): void
    {
        self::$params = self::$shared = null;
        self::$userValues = self::$chains = [];
    }

    /** Gia tri dang hieu luc cho nguoi dung $uid (mac dinh: nguoi dang dang nhap). */
    public static function get(string $key, string $fallback = '', ?int $uid = null): string
    {
        try {
            $p = self::params()[$key] ?? null;
            if (!$p) {
                return $fallback;
            }
            if ((int) $p['is_bridge']) {
                return self::bridgeValue($key) ?? $fallback;
            }
            $uid ??= (int) (di('auth')->id() ?? 0);
            [$value] = self::resolve($p, self::userChain($uid), self::valuesFor($uid));
            return $value ?? ($p['default_value'] === null || $p['default_value'] === '' ? $fallback : (string) $p['default_value']);
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * @param array $chain [[scope_type, scope_key], ...] tu uu tien thap den cao
     * @param array $values [param_id][scope_key] => ['v' => gia tri, 'l' => khoa]
     * @return array{0:?string,1:?string,2:bool} [gia tri, scope_key nguon, da bi khoa]
     */
    public static function resolve(array $param, array $chain, array $values): array
    {
        $value = $source = null;
        foreach ($chain as [$type, $key]) {
            $row = $values[(int) $param['id']][$key] ?? null;
            if ($row === null || !(int) $param['allow_' . $type]) {
                continue;
            }
            $value = (string) $row['v'];
            $source = $key;
            if ((int) $row['l']) {
                return [$value, $source, true];
            }
        }
        return [$value, $source, false];
    }

    /** @return array<string,array> param_key => dong sys_config_params */
    public static function params(): array
    {
        return self::$params ??= Cache::remember('sys_config', 'params', fn() => array_column(
            Repo::all('SELECT * FROM sys_config_params WHERE deleted_at IS NULL ORDER BY module, sort_order, param_key'), null, 'param_key'));
    }

    /** Gia tri cua he thong + moi don vi, kem gia tri rieng cua $uid. */
    public static function valuesFor(int $uid): array
    {
        $out = self::$shared ??= Cache::remember('sys_config', 'shared', fn() => self::loadValues('user_id IS NULL', []));
        if ($uid) {
            $own = self::$userValues[$uid] ??= Cache::remember('sys_config', 'u' . $uid, fn() => self::loadValues('user_id = ?', [$uid]));
            foreach ($own as $pid => $rows) {
                $out[$pid] = ($out[$pid] ?? []) + $rows;
            }
        }
        return $out;
    }

    private static function loadValues(string $where, array $bind): array
    {
        $out = [];
        foreach (Repo::all("SELECT param_id, scope_key, value, is_locked FROM sys_config_values WHERE deleted_at IS NULL AND $where", $bind) as $r) {
            $out[(int) $r['param_id']][$r['scope_key']] = ['v' => (string) $r['value'], 'l' => (int) $r['is_locked']];
        }
        return $out;
    }

    /** Chuoi cap cua mot nguoi dung: he thong, cong ty/chi nhanh cua don vi chinh (tu goc xuong), ca nhan. */
    public static function userChain(int $uid): array
    {
        if (!isset(self::$chains[$uid])) {
            $chain = [['system', 's']];
            if ($uid) {
                $nodeId = (int) Repo::val('SELECT un.node_id FROM sys_user_nodes un JOIN sys_org_nodes n ON n.id = un.node_id AND n.deleted_at IS NULL
                                           WHERE un.user_id = ? ORDER BY un.is_primary DESC, n.path LIMIT 1', [$uid]);
                $chain = array_merge($chain, self::nodeChain($nodeId), [['user', 'u' . $uid]]);
            }
            self::$chains[$uid] = $chain;
        }
        return self::$chains[$uid];
    }

    /** Cac cap cong ty/chi nhanh tren duong tu goc den don vi $nodeId (gom ca no). */
    public static function nodeChain(int $nodeId): array
    {
        $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$nodeId]) : '';
        $ids = array_map('intval', array_filter(explode('/', $path)));
        if (!$ids) {
            return [];
        }
        [$ph, $bind] = Repo::in($ids);
        $out = [];
        foreach (Repo::all("SELECT id, node_type FROM sys_org_nodes WHERE id IN ($ph) AND node_type IN ('company','branch') AND deleted_at IS NULL ORDER BY level", $bind) as $n) {
            $out[] = [$n['node_type'], 'n' . $n['id']];
        }
        return $out;
    }

    /** Tham so "cau noi": gia tri nam trong bang <module>settings cua module goc (xem config/sys_config_bridge.php). */
    public static function bridge(): array
    {
        static $map = null;
        return $map ??= require APP_PATH . '/config/sys_config_bridge.php';
    }

    /** Gia tri hien tai trong bang cua module goc; chua co dong thi la mac dinh cua tham so. */
    public static function bridgeValue(string $key): ?string
    {
        $b = self::bridge()[$key] ?? null;
        if (!$b) {
            return null;
        }
        $v = Repo::val("SELECT setting_value FROM {$b['table']} WHERE setting_key = ?", [$b['key']]);
        if ($v !== null) {
            return (string) $v;
        }
        $d = self::params()[$key]['default_value'] ?? null;
        return $d === null ? null : (string) $d;
    }
}
