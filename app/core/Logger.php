<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Di\Di;

/** Ghi Operation Log va Data Change Log vao sys_log (chi INSERT). */
final class Logger
{
    private static ?int $opId = null;
    private const MASK = ['password_hash', 'token_hash', 'session_token', 'password', 'totp_secret_enc'];

    public static function hasOperation(): bool
    {
        return self::$opId !== null;
    }

    public static function operation(string $type, string $description, ?string $username = null, ?int $userId = null): ?int
    {
        try {
            $di = Di::getDefault();
            $auth = $di->getShared('auth');
            $d = $di->has('dispatcher') ? $di->getShared('dispatcher') : null;
            $user = $auth->user();
            $row = [
                'user_id'        => $userId ?? ($user['id'] ?? null),
                'username'       => $username ?? ($user['username'] ?? null),
                'module'         => $d ? $d->getModuleName() : null,
                'controller'     => $d ? $d->getControllerName() : null,
                'action'         => $d ? $d->getActionName() : null,
                'operation_type' => $type,
                'description'    => mb_substr($description, 0, 500),
                'url'            => mb_substr((string) ($_SERVER['REQUEST_URI'] ?? ''), 0, 500),
                'ip'             => Auth::clientIp(),
                'user_agent'     => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at'     => Repo::now(),
            ];
            self::$opId = Repo::insert('sys_log_operation_logs', $row, false, false);
            return self::$opId;
        } catch (\Throwable $e) {
            self::fallback($e);
            return null;
        }
    }

    public static function data(string $table, $recordId, string $action, ?array $old, ?array $new): void
    {
        if (str_starts_with($table, 'sys_log')) {
            return;
        }
        try {
            $changed = [];
            if ($action === 'update' || $action === 'delete' || $action === 'restore') {
                foreach (array_keys(($new ?? []) + ($old ?? [])) as $k) {
                    if (in_array($k, ['updated_at', 'updated_by'], true)) {
                        continue;
                    }
                    if (($old[$k] ?? null) != ($new[$k] ?? null)) {
                        $changed[] = $k;
                    }
                }
                if ($action === 'update' && !$changed) {
                    return;
                }
            }
            $user = Di::getDefault()->getShared('auth')->user();
            Repo::insert('sys_log_data_logs', [
                'operation_log_id' => self::$opId,
                'table_name'       => $table,
                'record_id'        => (string) $recordId,
                'action'           => $action,
                'old_data'         => $old === null ? null : json_encode(self::mask($old), JSON_UNESCAPED_UNICODE),
                'new_data'         => $new === null ? null : json_encode(self::mask($new), JSON_UNESCAPED_UNICODE),
                'changed_fields'   => mb_substr(implode(',', $changed), 0, 500),
                'user_id'          => $user['id'] ?? null,
                'username'         => $user['username'] ?? null,
                'ip'               => Auth::clientIp(),
                'created_at'       => Repo::now(),
            ], false, false);
        } catch (\Throwable $e) {
            self::fallback($e);
        }
    }

    private static function mask(array $row): array
    {
        foreach (self::MASK as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null) {
                $row[$k] = '***';
            }
        }
        return $row;
    }

    private static function fallback(\Throwable $e): void
    {
        @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] LOGGER: ' . $e->getMessage() . "\n", FILE_APPEND);
    }
}
