<?php
declare(strict_types=1);

namespace App\Core\Monitor;

use App\Core\Backup\Backup;
use App\Core\Mail\Mail;
use App\Core\Notify;
use App\Core\Repo;

/**
 * Giam sat he thong (sys_monitor): thu thap CPU/RAM/o dia/CSDL/ung dung, do thoi gian phan hoi tung module,
 * danh gia nguong -> su co (mo/leo thang/tu dong dong) + thong bao. Chay moi phut tu bin/cron.php (tick) va khi xem bang dieu khien.
 */
final class Monitor
{
    /** code => [category, unit, warn, crit, enabled_default] ; gia tri cao hon nguong = xau */
    public const CHECKS = [
        'cpu_load'       => ['cpu', '%', 80, 95, 1],
        'mem_used'       => ['memory', '%', 85, 95, 1],
        'disk_used'      => ['disk', '%', 85, 95, 1],
        'db_latency'     => ['database', 'ms', 200, 1000, 1],
        'db_connections' => ['database', '%', 70, 90, 1],
        'app_storage'    => ['app', '', 1, 1, 1],
        'app_errors'     => ['app', '', 1, 10, 1],
        'resp_time'      => ['app', 'ms', 800, 2000, 1],
        'resp_errors'    => ['app', '', 1, 5, 1],
        'mail_queue'     => ['queue', '', 10, 50, 1],
        'backup_age'     => ['backup', 'h', 36, 96, 0],
        'cron_heartbeat' => ['cron', 'min', 5, 15, 1],
    ];
    private static array $cache = [];

    // ------------------------------------------------------------------ cai dat
    public static function setting(string $k, string $d = ''): string
    {
        if (!array_key_exists($k, self::$cache)) {
            $v = Repo::val('SELECT setting_value FROM sys_monitor_settings WHERE setting_key = ?', [$k]);
            self::$cache[$k] = $v === null || $v === false ? null : (string) $v;
        }
        return self::$cache[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO sys_monitor_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$cache[$k] = $v;
    }

    // ------------------------------------------------------------------ do tai nguyen
    private static function sh(string $cmd): ?string
    {
        $dis = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (!function_exists('shell_exec') || in_array('shell_exec', $dis, true)) {
            return null;
        }
        $o = @shell_exec($cmd);
        return is_string($o) && trim($o) !== '' ? trim($o) : null;
    }

    private static function isWin(): bool
    {
        return DIRECTORY_SEPARATOR === '\\';
    }

    /** @return array{0:int,1:int}|null [busy, total] jiffies (Linux) */
    private static function procStat(): ?array
    {
        $l = @file_get_contents('/proc/stat');
        if (!$l || !preg_match('/^cpu\s+(.+)$/m', $l, $m)) {
            return null;
        }
        $v = array_map('intval', preg_split('/\s+/', trim($m[1])));
        $total = array_sum(array_slice($v, 0, 8));
        $idle = ($v[3] ?? 0) + ($v[4] ?? 0);
        return [$total - $idle, $total];
    }

    public static function cpu(): ?float
    {
        if (self::isWin()) {
            $o = self::sh('powershell -NoProfile -Command "(Get-CimInstance Win32_Processor | Measure-Object -Property LoadPercentage -Average).Average"')
                ?? self::sh('wmic cpu get loadpercentage /value');
            return $o !== null && preg_match('/(\d+(?:\.\d+)?)/', $o, $m) ? min(100.0, (float) $m[1]) : null;
        }
        $a = self::procStat();
        if (!$a) {
            return null;
        }
        usleep(200000);
        $b = self::procStat();
        $dt = $b[1] - $a[1];
        return $dt > 0 ? round(100 * ($b[0] - $a[0]) / $dt, 1) : null;
    }

    /** @return array{0:int,1:int}|null [tong, da dung] byte */
    public static function memory(): ?array
    {
        if (self::isWin()) {
            $o = self::sh('powershell -NoProfile -Command "$o = Get-CimInstance Win32_OperatingSystem; \"$($o.TotalVisibleMemorySize) $($o.FreePhysicalMemory)\""')
                ?? self::sh('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /value');
            if ($o === null) {
                return null;
            }
            if (preg_match('/^(\d+)\s+(\d+)$/', $o, $m)) {
                [$t, $f] = [(int) $m[1], (int) $m[2]];
            } elseif (preg_match('/FreePhysicalMemory=(\d+)/', $o, $a) && preg_match('/TotalVisibleMemorySize=(\d+)/', $o, $b)) {
                [$t, $f] = [(int) $b[1], (int) $a[1]];
            } else {
                return null;
            }
            return [$t * 1024, ($t - $f) * 1024];
        }
        $l = @file_get_contents('/proc/meminfo');
        if (!$l || !preg_match('/MemTotal:\s+(\d+)/', $l, $t) || !preg_match('/MemAvailable:\s+(\d+)/', $l, $a)) {
            return null;
        }
        return [(int) $t[1] * 1024, ((int) $t[1] - (int) $a[1]) * 1024];
    }

    public static function disk(): array
    {
        $t = @disk_total_space(BASE_PATH);
        $f = @disk_free_space(BASE_PATH);
        return [$t ? (int) $t : null, $f !== false ? (int) $f : null];
    }

    /** @return array{ok:bool,ms:float,threads:?int,max:?int,size:?int,error:?string} */
    public static function database(): array
    {
        $t = microtime(true);
        try {
            Repo::val('SELECT 1');
            $ms = round((microtime(true) - $t) * 1000, 2);
            $th = Repo::one("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
            $mx = Repo::one("SHOW VARIABLES LIKE 'max_connections'");
            $sz = Repo::val('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()');
            return ['ok' => true, 'ms' => $ms, 'threads' => $th ? (int) $th['Value'] : null, 'max' => $mx ? (int) $mx['Value'] : null, 'size' => (int) $sz, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'ms' => round((microtime(true) - $t) * 1000, 2), 'threads' => null, 'max' => null, 'size' => null, 'error' => $e->getMessage()];
        }
    }

    /** Cac thu muc ghi duoc / thieu extension. @return string[] danh sach loi */
    public static function appProblems(): array
    {
        $p = [];
        foreach (['storage/cache', 'storage/sessions', 'storage/logs', 'storage/files', 'storage/backups', 'storage/tmp'] as $d) {
            $f = BASE_PATH . '/' . $d;
            if (!is_dir($f) || !is_writable($f)) {
                $p[] = $d;
            }
        }
        foreach (['phalcon', 'pdo_mysql', 'mbstring', 'zip', 'openssl'] as $x) {
            if (!extension_loaded($x)) {
                $p[] = 'ext:' . $x;
            }
        }
        return $p;
    }

    /** So loi trong app.log trong N phut gan day (chi doc phan cuoi tep). */
    public static function recentErrors(int $minutes = 15): int
    {
        $f = BASE_PATH . '/storage/logs/app.log';
        if (!is_file($f)) {
            return 0;
        }
        $size = filesize($f);
        $fh = fopen($f, 'rb');
        fseek($fh, max(0, $size - 262144));
        $txt = (string) stream_get_contents($fh);
        fclose($fh);
        $from = time() - $minutes * 60;
        $n = 0;
        if (preg_match_all('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\]/m', $txt, $m)) {
            foreach ($m[1] as $ts) {
                if (strtotime($ts) >= $from) {
                    $n++;
                }
            }
        }
        return $n;
    }

    /** Thoi gian phan hoi trung binh + so loi trong N phut. @return array{req:int,avg:?float,err:int} */
    public static function perfWindow(int $minutes = 5): array
    {
        $r = Repo::one('SELECT COALESCE(SUM(requests),0) req, COALESCE(SUM(total_ms),0) ms, COALESCE(SUM(errors),0) err FROM sys_monitor_perf WHERE bucket >= ?', [date('Y-m-d H:i:00', time() - $minutes * 60)]);
        return ['req' => (int) $r['req'], 'avg' => $r['req'] ? round($r['ms'] / $r['req'], 1) : null, 'err' => (int) $r['err']];
    }

    public static function version(): array
    {
        $oc = function_exists('opcache_get_status') ? @opcache_get_status(false) : null;
        return ['php' => PHP_VERSION, 'os' => PHP_OS_FAMILY, 'sapi' => PHP_SAPI, 'phalcon' => phpversion('phalcon') ?: '-', 'db' => (string) Repo::val('SELECT VERSION()'),
            'opcache' => $oc && !empty($oc['opcache_enabled']) ? round(100 * $oc['opcache_statistics']['opcache_hit_rate'], 1) : null, 'mem_limit' => (string) ini_get('memory_limit'), 'cores' => self::cores()];
    }

    private static function cores(): ?int
    {
        $n = (int) (getenv('NUMBER_OF_PROCESSORS') ?: 0);
        if (!$n && ($c = @file_get_contents('/proc/cpuinfo'))) {
            $n = substr_count($c, "\nprocessor");
            $n += strncmp($c, 'processor', 9) === 0 ? 1 : 0;
        }
        return $n ?: null;
    }

    // ------------------------------------------------------------------ anh chup
    /** Anh chup tuc thoi. */
    public static function snapshot(): array
    {
        [$mt, $mu] = self::memory() ?? [null, null];
        [$dt, $df] = self::disk();
        $db = self::database();
        $pw = self::perfWindow(1);
        $load = function_exists('sys_getloadavg') ? (sys_getloadavg()[0] ?? null) : null;
        return ['at' => date('Y-m-d H:i:s'), 'cpu' => self::cpu(), 'load1' => $load !== null ? round((float) $load, 2) : null, 'mem_total' => $mt, 'mem_used' => $mu, 'disk_total' => $dt, 'disk_free' => $df,
            'db' => $db, 'php_mem' => memory_get_peak_usage(true), 'req' => $pw['req'], 'avg_ms' => $pw['avg'], 'err' => $pw['err']];
    }

    /** Snapshot dung chung cho nhieu nguoi xem (cache 4 giay) de khong tao tai khi nhieu nguoi mo bang dieu khien. */
    public static function live(): array
    {
        $f = BASE_PATH . '/storage/tmp/mon_live.json';
        if (is_file($f) && time() - filemtime($f) < 4 && ($j = json_decode((string) @file_get_contents($f), true))) {
            return $j;
        }
        $s = self::snapshot();
        @file_put_contents($f, json_encode($s), LOCK_EX);
        return $s;
    }

    // ------------------------------------------------------------------ kiem tra + su co
    public static function seedChecks(): void
    {
        foreach (self::CHECKS as $code => [$cat, $unit, $w, $c, $en]) {
            Repo::exec('INSERT IGNORE INTO sys_monitor_checks (code, category, unit, warn_value, crit_value, enabled, created_at) VALUES (?,?,?,?,?,?,?)', [$code, $cat, $unit, $w, $c, $en, Repo::now()]);
        }
    }

    /** @return array{0:?float,1:string,2:array} gia tri, thong diep (khoa dich), tham so; gia tri null = khong do duoc */
    private static function measure(string $code, array $s): array
    {
        switch ($code) {
            case 'cpu_load':
                return [$s['cpu'], 'mon.m.cpu', ['v' => $s['cpu']]];
            case 'mem_used':
                return [$s['mem_total'] ? round(100 * $s['mem_used'] / $s['mem_total'], 1) : null, 'mon.m.mem', ['v' => $s['mem_total'] ? round(100 * $s['mem_used'] / $s['mem_total'], 1) : 0]];
            case 'disk_used':
                $v = $s['disk_total'] ? round(100 * ($s['disk_total'] - $s['disk_free']) / $s['disk_total'], 1) : null;
                return [$v, 'mon.m.disk', ['v' => $v]];
            case 'db_latency':
                return $s['db']['ok'] ? [(float) $s['db']['ms'], 'mon.m.db_ms', ['v' => $s['db']['ms']]] : [99999.0, 'mon.m.db_down', ['e' => mb_substr((string) $s['db']['error'], 0, 120)]];
            case 'db_connections':
                $v = $s['db']['max'] ? round(100 * $s['db']['threads'] / $s['db']['max'], 1) : null;
                return [$v, 'mon.m.db_conn', ['n' => $s['db']['threads'], 'max' => $s['db']['max']]];
            case 'app_storage':
                $p = self::appProblems();
                return [(float) count($p), $p ? 'mon.m.app_storage' : 'mon.m.app_ok', ['list' => implode(', ', $p)]];
            case 'app_errors':
                $n = self::recentErrors(15);
                return [(float) $n, 'mon.m.app_errors', ['n' => $n]];
            case 'resp_time':
                $w = self::perfWindow(5);
                return [$w['avg'], 'mon.m.resp', ['v' => $w['avg'], 'n' => $w['req']]];
            case 'resp_errors':
                $w = self::perfWindow(5);
                return [(float) $w['err'], 'mon.m.resp_err', ['n' => $w['err']]];
            case 'mail_queue':
                $n = (int) Repo::val("SELECT COUNT(*) FROM sys_email_messages WHERE deleted_at IS NULL AND (status = 'failed' OR (status = 'queued' AND next_attempt_at < ? ))", [date('Y-m-d H:i:s', time() - 900)]);
                return [(float) $n, 'mon.m.mail', ['n' => $n]];
            case 'backup_age':
                $t = Repo::val("SELECT MAX(finished_at) FROM sys_backup_backups WHERE status = 'completed' AND deleted_at IS NULL");
                $h = $t ? round((time() - strtotime((string) $t)) / 3600, 1) : 9999.0;
                return [$h, 'mon.m.backup', ['v' => $t ? $h : '∞']];
            case 'cron_heartbeat':
                $t = self::setting('last_tick', '');
                return $t === '' ? [null, 'mon.m.cron_never', []] : [round((time() - (int) $t) / 60, 1), 'mon.m.cron', ['v' => round((time() - (int) $t) / 60, 1)]];
        }
        return [null, '', []];
    }

    private static function level(float $v, array $c): string
    {
        return $v >= (float) $c['crit_value'] ? 'critical' : ($v >= (float) $c['warn_value'] ? 'warning' : 'ok');
    }

    /** Danh gia moi kiem tra, cap nhat trang thai + su co. @return array<string,array> ket qua theo ma */
    public static function evaluate(?array $snap = null, bool $notify = true): array
    {
        $snap ??= self::snapshot();
        self::seedChecks();
        $confirm = max(1, (int) self::setting('confirm_samples', '2'));
        $out = [];
        foreach (Repo::all('SELECT * FROM sys_monitor_checks WHERE deleted_at IS NULL') as $c) {
            if (!isset(self::CHECKS[$c['code']])) {
                continue;
            }
            if (!(int) $c['enabled']) {
                Repo::exec("UPDATE sys_monitor_checks SET last_level = 'unknown', breach_count = 0 WHERE id = ?", [$c['id']]);
                continue;
            }
            [$v, $key, $params] = self::measure($c['code'], $snap);
            $msg = $v === null ? '' : t($key, $params);
            $lvl = $v === null ? 'unknown' : self::level($v, $c);
            $br = $lvl === 'ok' || $lvl === 'unknown' ? 0 : (int) $c['breach_count'] + 1;
            Repo::exec('UPDATE sys_monitor_checks SET last_level = ?, last_val = ?, last_message = ?, last_checked_at = ?, breach_count = ? WHERE id = ?', [$lvl, $v, mb_substr($msg, 0, 290), Repo::now(), $br, $c['id']]);
            $out[$c['code']] = ['level' => $lvl, 'value' => $v, 'message' => $msg];
            if ($lvl !== 'unknown') {
                self::incident($c, $lvl, $v, $msg, $br >= $confirm, $notify);
            }
        }
        return $out;
    }

    private static function incident(array $c, string $lvl, ?float $v, string $msg, bool $confirmed, bool $notify): void
    {
        $open = Repo::one("SELECT * FROM sys_monitor_incidents WHERE check_code = ? AND status <> 'resolved' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1", [$c['code']]);
        $now = Repo::now();
        if ($lvl === 'ok') {
            if ($open) {
                Repo::exec("UPDATE sys_monitor_incidents SET status = 'resolved', resolved_at = ?, auto_resolved = 1, last_seen_at = ? WHERE id = ?", [$now, $now, $open['id']]);
                if ($notify && (int) self::setting('notify_resolved', '0')) {
                    self::alert($c['code'], 'resolved', $msg, true);
                }
            }
            return;
        }
        if (!$open) {
            if ($confirmed) {
                Repo::insert('sys_monitor_incidents', ['check_code' => $c['code'], 'severity' => $lvl, 'status' => 'open', 'message' => mb_substr($msg, 0, 290), 'value' => $v, 'peak_value' => $v, 'opened_at' => $now, 'last_seen_at' => $now], false, false);
                $notify && self::alert($c['code'], $lvl, $msg);
            }
            return;
        }
        $esc = $open['severity'] === 'warning' && $lvl === 'critical';
        Repo::exec('UPDATE sys_monitor_incidents SET severity = ?, message = ?, value = ?, peak_value = GREATEST(COALESCE(peak_value, 0), ?), last_seen_at = ? WHERE id = ?', [$esc ? 'critical' : $open['severity'], mb_substr($msg, 0, 290), $v, $v ?? 0, $now, $open['id']]);
        if ($esc && $notify) {
            self::alert($c['code'], 'critical', $msg);
        }
    }

    /** Thong bao cho quan tri he thong (+ email rieng neu cau hinh). */
    private static function alert(string $code, string $level, string $msg, bool $resolved = false): void
    {
        try {
            $title = t('mon.chk.' . $code);
            Notify::event(Backup::superAdmins(), 'mon.n_incident', ['level' => t('mon.lv.' . $level), 'check' => $title, 'msg' => $msg],
                ['category' => 'system', 'level' => $level === 'critical' ? 'danger' : ($level === 'warning' ? 'warning' : 'success'), 'link' => 'sys_monitor/incidents']);
            $to = Mail::emails(self::setting('alert_emails', ''));
            if ($to && !$resolved || ($to && $resolved)) {
                Mail::fromTemplate('GENERIC', array_map(fn($e) => ['email' => $e, 'name' => null, 'lang' => 'vi'], $to),
                    ['title' => '[' . strtoupper($level) . '] ' . $title, 'body' => $msg, 'link' => Mail::appUrl() . '/sys_monitor/incidents'], ['source' => 'monitor']);
            }
        } catch (\Throwable $e) {
            error_log('monitor alert: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------ cron
    /** Moi phut: luu mau, danh gia, don dep. */
    public static function tick(): string
    {
        self::seedChecks();
        if (!(int) self::setting('enabled', '1')) {
            return 'disabled';
        }
        self::saveSetting('last_tick', (string) time());
        $s = self::snapshot();
        $interval = max(1, (int) self::setting('sample_minutes', '1'));
        $last = Repo::val('SELECT MAX(sampled_at) FROM sys_monitor_metrics');
        if (!$last || time() - strtotime((string) $last) >= $interval * 60 - 5) {
            Repo::exec('INSERT INTO sys_monitor_metrics (sampled_at, cpu_pct, load1, mem_total, mem_used, disk_total, disk_free, db_ms, db_threads, db_max_conn, db_size, php_mem, req_count, avg_ms, err_count) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$s['at'], $s['cpu'], $s['load1'], $s['mem_total'], $s['mem_used'], $s['disk_total'], $s['disk_free'], $s['db']['ms'], $s['db']['threads'], $s['db']['max'], $s['db']['size'], $s['php_mem'], $s['req'], $s['avg_ms'], $s['err']]);
        }
        self::evaluate($s);
        if (date('i') === '07') { // moi gio 1 lan
            $d = max(1, (int) self::setting('retention_days', '14'));
            $cut = date('Y-m-d H:i:s', time() - $d * 86400);
            Repo::exec('DELETE FROM sys_monitor_metrics WHERE sampled_at < ?', [$cut]);
            Repo::exec('DELETE FROM sys_monitor_perf WHERE bucket < ?', [$cut]);
            Repo::exec('DELETE FROM sys_monitor_slow WHERE occurred_at < ?', [$cut]);
            Repo::exec("DELETE FROM sys_monitor_incidents WHERE status = 'resolved' AND resolved_at < ?", [date('Y-m-d H:i:s', time() - 365 * 86400)]);
        }
        return 'ok';
    }

    // ------------------------------------------------------------------ do thoi gian phan hoi
    /** Goi sau khi tra phan hoi cho nguoi dung (khong lam cham ho). */
    public static function record(string $module, string $path, string $method, int $status, float $ms, int $mem): void
    {
        if (!(int) self::setting('perf_enabled', '1') || $path === 'sys_monitor/live') {
            return;
        }
        $module = preg_match('/^[a-z0-9_]{3,20}$/', $module) ? $module : 'other';
        $b = date('Y-m-d H:i:00');
        Repo::exec('INSERT INTO sys_monitor_perf (bucket, module, requests, total_ms, max_ms, errors, total_mem) VALUES (?,?,1,?,?,?,?)
            ON DUPLICATE KEY UPDATE requests = requests + 1, total_ms = total_ms + VALUES(total_ms), max_ms = GREATEST(max_ms, VALUES(max_ms)), errors = errors + VALUES(errors), total_mem = total_mem + VALUES(total_mem)',
            [$b, $module, (int) round($ms), (int) round($ms), $status >= 500 ? 1 : 0, $mem]);
        if ($ms >= max(100, (int) self::setting('slow_ms', '1500'))) {
            $uid = null;
            try {
                $uid = di('auth')->id();
            } catch (\Throwable $e) {
            }
            Repo::exec('INSERT INTO sys_monitor_slow (occurred_at, module, method, path, status_code, duration_ms, mem_bytes, user_id) VALUES (?,?,?,?,?,?,?,?)',
                [Repo::now(), $module, substr($method, 0, 8), mb_substr($path, 0, 250), $status, (int) round($ms), $mem, $uid]);
        }
    }
}
