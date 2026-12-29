<?php
declare(strict_types=1);

namespace App\Core\Scheduler;

use App\Core\Notify;
use App\Core\Repo;

/** Lap lich tac vu tu dong (sys_scheduler): lich co dinh/dinh ky, chay nen qua cron, lich su, thu lai theo backoff. */
final class Scheduler
{
    private static array $set = [];

    public static function setting(string $k, string $d = ''): string
    {
        if (!self::$set) {
            foreach (Repo::all('SELECT setting_key, setting_value FROM sys_scheduler_settings') as $r) {
                self::$set[$r['setting_key']] = (string) $r['setting_value'];
            }
        }
        return self::$set[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO sys_scheduler_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$set[$k] = $v;
    }

    public static function handlers(): array
    {
        return (array) require APP_PATH . '/config/scheduler.php';
    }

    public static function noop(array $p = []): string
    {
        return 'noop';
    }

    public static function purge(array $p = []): string
    {
        $d = max(1, (int) self::setting('history_days', '90'));
        Repo::exec('DELETE FROM sys_scheduler_runs WHERE started_at < ?', [date('Y-m-d H:i:s', time() - $d * 86400)]);
        return 'ok';
    }

    public static function parseParams(?string $s): array
    {
        $o = [];
        foreach (preg_split('/[;\n]+/', (string) $s) as $kv) {
            if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]{0,30})\s*=\s*(.{0,100}?)\s*$/', $kv, $m)) {
                $o[$m[1]] = $m[2];
            }
        }
        return $o;
    }

    /** Thoi diem chay ke tiep sau $from (timestamp). null neu khong con lan nao. */
    public static function next(array $t, ?int $from = null): ?string
    {
        $from = $from ?? time();
        $type = $t['schedule_type'];
        switch ($type) {
            case 'interval':
                return date('Y-m-d H:i:s', $from + max(1, (int) $t['interval_minutes']) * 60);
            case 'once':
                return $t['run_at'] && strtotime((string) $t['run_at']) > $from ? (string) $t['run_at'] : null;
            case 'daily':
            case 'weekly':
            case 'monthly':
                $hm = preg_match('/^\d{2}:\d{2}$/', (string) $t['run_time']) ? $t['run_time'] : '00:00';
                for ($i = 0; $i <= 62; $i++) {
                    $day = strtotime(date('Y-m-d', $from) . " +$i day");
                    $ts = strtotime(date('Y-m-d', $day) . ' ' . $hm . ':00');
                    if ($ts <= $from) {
                        continue;
                    }
                    if ($type === 'weekly' && (int) date('w', $ts) !== (int) $t['weekday']) {
                        continue;
                    }
                    if ($type === 'monthly') {
                        $md = min((int) $t['monthday'] ?: 1, (int) date('t', $ts));
                        if ((int) date('j', $ts) !== $md) {
                            continue;
                        }
                    }
                    return date('Y-m-d H:i:s', $ts);
                }
        }
        return null;
    }

    public static function run(array $t, string $trigger = 'schedule', int $attempt = 1, ?int $parent = null, ?int $uid = null): int
    {
        $h = self::handlers()[$t['handler']] ?? null;
        $runId = Repo::insert('sys_scheduler_runs', ['task_id' => $t['id'], 'parent_id' => $parent, 'trigger_type' => $trigger, 'attempt' => $attempt, 'user_id' => $uid, 'started_at' => date('Y-m-d H:i:s'), 'status' => 'running'], false, false);
        $t0 = microtime(true);
        $out = '';
        $err = null;
        try {
            if (!$h || !is_callable([$h[0], $h[1]])) {
                throw new \RuntimeException('sch.err.handler');
            }
            @set_time_limit(300);
            $out = (string) call_user_func([$h[0], $h[1]], self::parseParams($t['params']));
        } catch (\Throwable $e) {
            $err = preg_match('/^sch\.err\./', $e->getMessage()) ? t($e->getMessage()) : mb_substr($e->getMessage(), 0, 400);
            error_log('[sys_scheduler] ' . $t['code'] . ': ' . $e->getMessage());
        }
        $status = 'ok';
        $retryAt = null;
        if ($err !== null) {
            if ($attempt <= (int) $t['max_retries']) {
                $status = 'retry';
                $retryAt = date('Y-m-d H:i:s', time() + (int) $t['retry_minutes'] * 60 * (2 ** ($attempt - 1)));
            } else {
                $status = 'failed';
            }
        }
        Repo::exec('UPDATE sys_scheduler_runs SET status = ?, output = ?, error = ?, duration_ms = ?, next_retry_at = ?, finished_at = ? WHERE id = ?',
            [$status, mb_substr($out, 0, 1000), $err, (int) round((microtime(true) - $t0) * 1000), $retryAt, date('Y-m-d H:i:s'), $runId]);
        Repo::exec('UPDATE sys_scheduler_tasks SET last_run_at = ?, last_status = ?, running_since = NULL WHERE id = ?', [date('Y-m-d H:i:s'), $status, $t['id']]);
        if ($status === 'failed') {
            try {
                $ids = array_map('intval', array_column(Repo::all("SELECT DISTINCT ur.user_id FROM sys_acl_user_roles ur JOIN sys_acl_roles r ON r.id = ur.role_id WHERE r.code = 'SUPER_ADMIN'"), 'user_id')) ?: [1];
                Notify::event($ids, 'sch.alert', ['task' => $t['name'], 'err' => mb_substr((string) $err, 0, 120)]);
            } catch (\Throwable $e) {
            }
        }
        return $runId;
    }

    /** Cron moi phut. */
    public static function tick(): string
    {
        if (self::setting('enabled', '1') !== '1') {
            return 'disabled';
        }
        $now = date('Y-m-d H:i:s');
        $n = 0;
        // giai phong tac vu treo (qua 30 phut)
        Repo::exec("UPDATE sys_scheduler_tasks SET running_since = NULL WHERE running_since < ?", [date('Y-m-d H:i:s', time() - 1800)]);
        foreach (Repo::all("SELECT * FROM sys_scheduler_runs WHERE status = 'retry' AND next_retry_at <= ? ORDER BY id LIMIT 20", [$now]) as $r) {
            if (Repo::affected("UPDATE sys_scheduler_runs SET status = 'error' WHERE id = ? AND status = 'retry'", [$r['id']]) < 1) {
                continue;
            }
            $t = Repo::one('SELECT * FROM sys_scheduler_tasks WHERE id = ? AND deleted_at IS NULL AND enabled = 1', [$r['task_id']]);
            if ($t) {
                self::run($t, 'retry', (int) $r['attempt'] + 1, (int) ($r['parent_id'] ?: $r['id']));
                $n++;
            }
        }
        foreach (Repo::all("SELECT * FROM sys_scheduler_tasks WHERE deleted_at IS NULL AND enabled = 1 AND schedule_type <> 'manual' AND next_run_at IS NOT NULL AND next_run_at <= ? AND running_since IS NULL ORDER BY next_run_at LIMIT 30", [$now]) as $t) {
            $nx = self::next($t);
            if (Repo::affected('UPDATE sys_scheduler_tasks SET running_since = ?, next_run_at = ?, enabled = ? WHERE id = ? AND next_run_at <= ? AND running_since IS NULL',
                [$now, $nx, ($t['schedule_type'] === 'once' && !$nx) ? 0 : $t['enabled'], $t['id'], $now]) < 1) {
                continue;
            }
            self::run($t);
            $n++;
        }
        return $n . ' task(s)';
    }

    /** Dat lai next_run_at khi luu tac vu. */
    public static function reschedule(int $id): void
    {
        $t = Repo::one('SELECT * FROM sys_scheduler_tasks WHERE id = ?', [$id]);
        if ($t) {
            Repo::exec('UPDATE sys_scheduler_tasks SET next_run_at = ? WHERE id = ?', [$t['schedule_type'] === 'manual' ? null : self::next($t), $id]);
        }
    }
}
