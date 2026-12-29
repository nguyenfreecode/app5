<?php
declare(strict_types=1);

namespace App\Modules\Sys_config;

use App\Core\Cache\Cache;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Maint\Maint;
use App\Core\Repo;

/** Nghiep vu cau hinh: pham vi, kiem tra gia tri, ghi gia tri + lich su, khoi phuc. */
final class Svc
{
    public const SCOPES = ['system', 'company', 'branch', 'user'];

    /* ---------------- pham vi ---------------- */

    /** @return ?array{type:string,node:?int,user:?int,key:string} null neu doi tuong khong ton tai */
    public static function scope(string $type, int $id): ?array
    {
        if ($type === 'system') {
            return ['type' => $type, 'node' => null, 'user' => null, 'key' => 's'];
        }
        if ($type === 'company' || $type === 'branch') {
            $ok = Repo::val('SELECT id FROM sys_org_nodes WHERE id = ? AND node_type = ? AND deleted_at IS NULL', [$id, $type]);
            return $ok ? ['type' => $type, 'node' => $id, 'user' => null, 'key' => 'n' . $id] : null;
        }
        if ($type === 'user') {
            $ok = Repo::val('SELECT id FROM sys_user_users WHERE id = ? AND deleted_at IS NULL', [$id]);
            return $ok ? ['type' => $type, 'node' => null, 'user' => $id, 'key' => 'u' . $id] : null;
        }
        return null;
    }

    /** Nguoi hien tai co quyen $code tren pham vi nay khong. */
    public static function allowed(array $scope, string $code): bool
    {
        $acl = di('acl');
        if (!$acl->can($code)) {
            return false;
        }
        $write = !str_ends_with($code, '.view');
        if ($scope['type'] === 'system') {
            return !$write || $acl->scope($code) === null;
        }
        if ($scope['node']) {
            return $acl->canNode($code, $scope['node']);
        }
        $nodes = $acl->scope($code);
        if ($nodes !== null) {
            [$ph, $bind] = Repo::in($nodes);
            if (!Repo::val("SELECT COUNT(*) FROM sys_user_nodes WHERE user_id = ? AND node_id IN ($ph)", array_merge([$scope['user']], $bind))) {
                return false;
            }
        }
        return !$write || $acl->canManageUser($scope['user']);
    }

    /** Chuoi cap dan toi pham vi (gom ca chinh no) - dung de tinh gia tri ke thua. */
    public static function chain(array $scope): array
    {
        if ($scope['type'] === 'system') {
            return [['system', 's']];
        }
        if ($scope['node']) {
            return array_merge([['system', 's']], Config::nodeChain($scope['node']));
        }
        return Config::userChain($scope['user']);
    }

    /** Cap tren da khoa tham so nay (cap duoi khong duoc ghi de). */
    public static function lockedAbove(array $param, array $scope): bool
    {
        if ((int) $param['is_bridge']) {
            return false;
        }
        $above = array_values(array_filter(self::chain($scope), fn($c) => $c[1] !== $scope['key']));
        return Config::resolve($param, $above, Config::valuesFor((int) $scope['user']))[2];
    }

    /* ---------------- tham so cau noi ---------------- */

    /** Quyen cua module goc: tham so cau noi doi them quyen nay ($action = view|edit). */
    public static function bridgeAllowed(array $param, string $action): bool
    {
        if (!(int) $param['is_bridge']) {
            return true;
        }
        $b = Config::bridge()[$param['param_key']] ?? null;
        if (!$b) {
            return false;
        }
        $code = $b['perm'] . '.' . $action;
        return di('acl')->can($code) && ($action === 'view' || di('acl')->scope($code) === null);
    }

    /* ---------------- gia tri ---------------- */

    /** @return array<string,string> gia tri => nhan, tu cac dong "gia_tri=Nhan" */
    public static function options(array $param): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $param['options']) as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$v, $label] = array_pad(explode('=', $line, 2), 2, null);
            $out[trim($v)] = trim($label ?? $v);
        }
        return $out;
    }

    /** Chuan hoa va kiem tra gia tri; nem InvalidArgumentException neu khong hop le. */
    public static function validate(array $param, string $raw): string
    {
        $raw = trim($raw);
        $bad = new \InvalidArgumentException(self::label($param));
        switch ($param['data_type']) {
            case 'bool':
                return $raw === '1' ? '1' : '0';
            case 'int':
                if (!preg_match('/^-?\d{1,12}$/', $raw)
                    || ($param['min_value'] !== null && (int) $raw < (int) $param['min_value'])
                    || ($param['max_value'] !== null && (int) $raw > (int) $param['max_value'])) {
                    throw $bad;
                }
                return (string) (int) $raw;
            case 'select':
                if (!array_key_exists($raw, self::options($param))) {
                    throw $bad;
                }
                return $raw;
            default:
                if (mb_strlen($raw) > 1000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $raw)) {
                    throw $bad;
                }
                return $raw;
        }
    }

    public static function label(array $param): string
    {
        return $param['label_key'] ? t($param['label_key']) : (string) $param['name'];
    }

    public static function moduleLabel(string $module): string
    {
        return $module === 'core' ? t('sys_config.mod_core') : t('module.' . $module);
    }

    /** Gia tri dat rieng tai pham vi (null = dang ke thua). @return array{0:?string,1:int} [gia tri, khoa] */
    public static function current(array $param, array $scope): array
    {
        if ((int) $param['is_bridge']) {
            return [Config::bridgeValue($param['param_key']), 0];
        }
        $r = Repo::one('SELECT value, is_locked FROM sys_config_values WHERE param_id = ? AND scope_key = ? AND deleted_at IS NULL', [$param['id'], $scope['key']]);
        return $r ? [(string) $r['value'], (int) $r['is_locked']] : [null, 0];
    }

    public static function newBatch(): string
    {
        return bin2hex(random_bytes(8));
    }

    /**
     * Ghi mot thay doi (value = null: bo gia tri rieng, quay ve ke thua) kem lich su. Goi trong Repo::tx.
     * Nguoi goi phai kiem tra quyen va validate truoc.
     */
    public static function write(array $param, array $scope, ?string $value, int $locked, string $batch, string $action, string $reason = ''): bool
    {
        [$old, $oldLocked] = self::current($param, $scope);
        if ($value === null) {
            $locked = 0;
        }
        if ($old === $value && $oldLocked === $locked) {
            return false;
        }
        if ((int) $param['is_bridge']) {
            if ($value === null || $scope['type'] !== 'system') {
                return false;
            }
            self::writeBridge($param['param_key'], $old, $value);
        } else {
            $row = Repo::one('SELECT id, deleted_at FROM sys_config_values WHERE param_id = ? AND scope_key = ? FOR UPDATE', [$param['id'], $scope['key']]);
            if ($value === null) {
                if ($row) {
                    Repo::softDelete('sys_config_values', (int) $row['id']);
                }
            } elseif ($row) {
                Repo::update('sys_config_values', (int) $row['id'], ['value' => $value, 'is_locked' => $locked, 'deleted_at' => null, 'deleted_by' => null]);
            } else {
                Repo::insert('sys_config_values', ['param_id' => $param['id'], 'scope_type' => $scope['type'], 'node_id' => $scope['node'],
                    'user_id' => $scope['user'], 'scope_key' => $scope['key'], 'value' => $value, 'is_locked' => $locked]);
            }
        }
        Repo::insert('sys_config_history', [
            'batch_id' => $batch, 'param_id' => $param['id'], 'param_key' => $param['param_key'],
            'scope_type' => $scope['type'], 'node_id' => $scope['node'], 'user_id' => $scope['user'],
            'old_value' => $old, 'new_value' => $value, 'old_locked' => $oldLocked, 'new_locked' => $locked,
            'action' => $action, 'reason' => $reason === '' ? null : mb_substr($reason, 0, 300),
            'changed_by' => Repo::uid(), 'changed_at' => Repo::now(), 'ip' => \App\Core\Auth::clientIp(),
        ], false, false);
        Config::flush();
        return true;
    }

    private static function writeBridge(string $key, ?string $old, string $value): void
    {
        $b = Config::bridge()[$key];
        Repo::exec("INSERT INTO {$b['table']} (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$b['key'], $value]);
        Logger::data($b['table'], $b['key'], 'update', ['setting_value' => $old], ['setting_value' => $value]);
    }

    /** Sau khi commit: lam moi cache cua cac module goc. */
    public static function afterCommit(): void
    {
        Config::flush();
        Cache::flush('sys_config', 'system', null, false);
        Cache::flush('settings', 'system', null, false);
        Cache::rebuildPolicy();
        Maint::forget();
    }

    /**
     * Dua cac thay doi trong lich su ve gia tri cu (tat ca hoac khong gi ca).
     * @param array $rows dong sys_config_history, moi nhat truoc
     * @return int so muc da doi
     */
    public static function restore(array $rows, string $reason = ''): int
    {
        $params = array_column(Config::params(), null, 'id');
        $plan = [];
        foreach ($rows as $h) {
            $p = $params[$h['param_id']] ?? null;
            $scope = self::scope($h['scope_type'], (int) ($h['node_id'] ?? $h['user_id'] ?? 0));
            if (!$p || !$scope) {
                throw new \RuntimeException(t('sys_config.err.gone') . ' (' . $h['param_key'] . ')');
            }
            if (!self::allowed($scope, 'sys_config.values.edit') || !self::bridgeAllowed($p, 'edit') || self::lockedAbove($p, $scope)) {
                throw new \RuntimeException(t('sys_config.err.denied') . ' (' . $h['param_key'] . ')');
            }
            $value = $h['old_value'];
            if ($value !== null) {
                try {
                    $value = self::validate($p, (string) $value);
                } catch (\InvalidArgumentException $e) {
                    throw new \RuntimeException(t('msg.invalid_value') . ': ' . $e->getMessage());
                }
            }
            $plan[] = [$p, $scope, $value, (int) $h['old_locked']];
        }
        $batch = self::newBatch();
        $n = Repo::tx(function () use ($plan, $batch, $reason) {
            $n = 0;
            foreach ($plan as [$p, $scope, $value, $locked]) {
                $n += self::write($p, $scope, $value, $locked, $batch, 'restore', $reason) ? 1 : 0;
            }
            return $n;
        });
        self::afterCommit();
        return $n;
    }
}
