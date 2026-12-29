<?php
declare(strict_types=1);

namespace App\Core\Maint;

use App\Core\Cache\Cache;
use App\Core\Repo;

/** Bao tri he thong (sys_maintenance): cua so bao tri (thong bao/chan truy cap), lich su bao tri-nang cap, don dep du lieu tam, kiem tra sau bao tri. */
final class Maint
{
    public const DEFAULTS = ['notice_hours' => '24', 'tmp_days' => '2', 'sessions_days' => '30', 'log_days' => '365', 'auto_cleanup' => '1', 'post_check' => '1'];
    private static array $set = [];

    public static function setting(string $k): string
    {
        if (!self::$set) {
            try {
                foreach (Repo::all('SELECT setting_key, setting_value FROM sys_maintenance_settings') as $r) {
                    self::$set[$r['setting_key']] = (string) $r['setting_value'];
                }
            } catch (\Throwable $e) {
            }
            self::$set['_l'] = '1';
        }
        return self::$set[$k] ?? self::DEFAULTS[$k] ?? '';
    }

    public static function forget(): void
    {
        Cache::forget('app', 'maint_block');
        Cache::forget('app', 'maint_banner');
    }

    /** Cua so bao tri dang chan truy cap (nguoi dung thuong), hoac null. */
    public static function blocking(): ?array
    {
        $r = Cache::remember('app', 'maint_block', function () {
            try {
                $now = date('Y-m-d H:i:s');
                return Repo::one("SELECT id, title, message, ends_at FROM sys_maintenance_windows WHERE deleted_at IS NULL AND mode = 'block' AND status IN ('scheduled','active') AND starts_at <= ? AND ends_at > ? ORDER BY starts_at LIMIT 1", [$now, $now]) ?: ['none' => 1];
            } catch (\Throwable $e) {
                return ['none' => 1];
            }
        }, 30);
        return isset($r['none']) ? null : $r;
    }

    /** Thong bao hien tren giao dien: dang bao tri hoac sap toi (trong notice_hours). */
    public static function banner(): array
    {
        return (array) Cache::remember('app', 'maint_banner', function () {
            try {
                $now = date('Y-m-d H:i:s');
                $lim = date('Y-m-d H:i:s', time() + max(1, (int) self::setting('notice_hours')) * 3600);
                return Repo::all("SELECT id, title, message, mode, starts_at, ends_at FROM sys_maintenance_windows WHERE deleted_at IS NULL AND status IN ('scheduled','active') AND ends_at > ? AND starts_at <= ? ORDER BY starts_at LIMIT 3", [$now, $lim]);
            } catch (\Throwable $e) {
                return [];
            }
        }, 60);
    }

    public static function page(array $m): string
    {
        $msg = $m['message'] ?: t('mt.default_msg');
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>503</title></head><body style="font-family:sans-serif;text-align:center;margin-top:15vh"><h2>' . e(t('mt.page_title')) . '</h2><p><strong>' . e($m['title']) . '</strong></p><p>' . e($msg) . '</p><p>' . e(t('mt.until')) . ': ' . e(fmt_datetime($m['ends_at'])) . '</p><p><a href="' . e(url('sys_user/auth/logout')) . '">' . e(t('menu.logout')) . '</a></p></body></html>';
    }

    public static function log(?int $windowId, string $type, string $title, string $result = 'ok', ?string $details = null, ?string $version = null, ?int $uid = null): void
    {
        Repo::exec('INSERT INTO sys_maintenance_logs (window_id, log_type, title, version, result, details, user_id, created_at) VALUES (?,?,?,?,?,?,?,?)',
            [$windowId, $type, mb_substr($title, 0, 150), $version, $result, $details !== null ? mb_substr($details, 0, 1000) : null, $uid ?? Repo::uid(), date('Y-m-d H:i:s')]);
    }

    /** Kiem tra suc khoe he thong sau bao tri (dung bo kiem tra cua sys_monitor). @return array{0:string,1:string} [muc, tom tat] */
    public static function postCheck(): array
    {
        try {
            $res = \App\Core\Monitor\Monitor::evaluate(null, false);
            $bad = [];
            foreach ($res as $code => $r) {
                $lv = (string) ($r['level'] ?? $r['status'] ?? 'ok');
                if ($lv !== 'ok' && $lv !== 'unknown') {
                    $bad[] = $code . '=' . $lv;
                }
            }
            $db = true;
            Repo::val('SELECT 1');
        } catch (\Throwable $e) {
            return ['error', mb_substr($e->getMessage(), 0, 200)];
        }
        if (!$bad) {
            return ['ok', t('mt.check_ok', ['n' => count($res)])];
        }
        return [in_array('critical', array_map(fn($x) => substr($x, strpos($x, '=') + 1), $bad), true) ? 'error' : 'warning', implode(', ', $bad)];
    }

    /** Cron: chuyen trang thai cua so, thong bao truoc, kiem tra sau bao tri, don dep tu dong. */
    public static function tick(array $p = []): string
    {
        $now = date('Y-m-d H:i:s');
        $n = 0;
        foreach (Repo::all("SELECT * FROM sys_maintenance_windows WHERE deleted_at IS NULL AND status = 'scheduled' AND starts_at <= ? AND ends_at > ?", [$now, $now]) as $w) {
            if (Repo::affected("UPDATE sys_maintenance_windows SET status = 'active' WHERE id = ? AND status = 'scheduled'", [$w['id']]) > 0) {
                self::log((int) $w['id'], $w['kind'] === 'upgrade' ? 'upgrade' : 'maintenance', $w['title'] . ' — ' . t('mt.st.active'), 'ok', null, $w['version'], 0);
                $n++;
            }
        }
        foreach (Repo::all("SELECT * FROM sys_maintenance_windows WHERE deleted_at IS NULL AND status IN ('scheduled','active') AND ends_at <= ?", [$now]) as $w) {
            if (Repo::affected("UPDATE sys_maintenance_windows SET status = 'done' WHERE id = ? AND status IN ('scheduled','active')", [$w['id']]) < 1) {
                continue;
            }
            $res = 'ok';
            $sum = null;
            if (self::setting('post_check') === '1') {
                [$res, $sum] = self::postCheck();
                Repo::exec('UPDATE sys_maintenance_windows SET check_result = ? WHERE id = ?', [mb_substr($res . ': ' . $sum, 0, 500), $w['id']]);
            }
            self::log((int) $w['id'], 'check', $w['title'] . ' — ' . t('mt.st.done'), $res, $sum, $w['version'], 0);
            $n++;
        }
        $lim = date('Y-m-d H:i:s', time() + max(1, (int) self::setting('notice_hours')) * 3600);
        foreach (Repo::all("SELECT * FROM sys_maintenance_windows WHERE deleted_at IS NULL AND status = 'scheduled' AND notified = 0 AND starts_at <= ?", [$lim]) as $w) {
            if (Repo::affected('UPDATE sys_maintenance_windows SET notified = 1 WHERE id = ? AND notified = 0', [$w['id']]) < 1) {
                continue;
            }
            $ids = array_column(Repo::all("SELECT id FROM sys_user_users WHERE status = 'active' AND deleted_at IS NULL LIMIT 20000"), 'id');
            \App\Core\Notify::event($ids, 'mt.notice', ['title' => $w['title'], 'from' => fmt_datetime($w['starts_at']), 'to' => fmt_datetime($w['ends_at'])], ['category' => 'system', 'level' => 'warning']);
            $n++;
        }
        if ($n) {
            self::forget();
        }
        if (self::setting('auto_cleanup') === '1' && (int) date('G') === 3 && (int) date('i') < 5 && !Repo::val("SELECT COUNT(*) FROM sys_maintenance_logs WHERE log_type = 'cleanup' AND created_at > ?", [date('Y-m-d H:i:s', time() - 7200)])) {
            self::cleanup(true);
        }
        Repo::exec('DELETE FROM sys_maintenance_logs WHERE created_at < ?', [date('Y-m-d H:i:s', time() - max(1, (int) self::setting('log_days')) * 86400)]);
        return $n . ' change(s)';
    }

    /** Ke hoach don dep: [ ['key','count','bytes'] ... ] */
    public static function plan(): array
    {
        $tmpDays = max(0, (int) self::setting('tmp_days'));
        $sesDays = max(1, (int) self::setting('sessions_days'));
        $o = [];
        $files = self::oldFiles(BASE_PATH . '/storage/tmp', $tmpDays * 86400, ['.gitkeep', 'maintenance'], ['lock']);
        $o[] = ['key' => 'tmp', 'count' => count($files), 'bytes' => array_sum(array_column($files, 1))];
        $sess = self::oldFiles(BASE_PATH . '/storage/sessions', 86400, ['.gitkeep'], []);
        $o[] = ['key' => 'sessions_files', 'count' => count($sess), 'bytes' => array_sum(array_column($sess, 1))];
        $o[] = ['key' => 'sessions_db', 'count' => (int) Repo::val('SELECT COUNT(*) FROM sys_user_sessions WHERE (revoked_at IS NOT NULL OR expires_at < ?) AND COALESCE(revoked_at, expires_at) < ?', [date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() - $sesDays * 86400)]), 'bytes' => 0];
        $o[] = ['key' => 'resets', 'count' => (int) Repo::val('SELECT COUNT(*) FROM sys_user_password_resets WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 7 * 86400)]), 'bytes' => 0];
        return $o;
    }

    private static function oldFiles(string $dir, int $age, array $skipNames, array $skipExt): array
    {
        $out = [];
        if (!is_dir($dir)) {
            return $out;
        }
        $cut = time() - $age;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->isFile() && !$f->isLink() && !in_array($f->getFilename(), $skipNames, true) && !in_array(strtolower($f->getExtension()), $skipExt, true) && $f->getMTime() < $cut) {
                $out[] = [$f->getPathname(), $f->getSize()];
            }
        }
        return $out;
    }

    /** Thuc hien don dep; tra ve tom tat. */
    public static function cleanup($apply = true): string
    {
        $tmpDays = max(0, (int) self::setting('tmp_days'));
        $sesDays = max(1, (int) self::setting('sessions_days'));
        $freed = 0;
        $n = 0;
        foreach ([[BASE_PATH . '/storage/tmp', $tmpDays * 86400, ['.gitkeep', 'maintenance'], ['lock']], [BASE_PATH . '/storage/sessions', 86400, ['.gitkeep'], []]] as [$d, $a, $s, $x]) {
            foreach (self::oldFiles($d, $a, $s, $x) as [$path, $size]) {
                if (@unlink($path)) {
                    $n++;
                    $freed += $size;
                }
            }
        }
        Repo::exec('DELETE FROM sys_user_sessions WHERE (revoked_at IS NOT NULL OR expires_at < ?) AND COALESCE(revoked_at, expires_at) < ?', [date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() - $sesDays * 86400)]);
        Repo::exec('DELETE FROM sys_user_password_resets WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 7 * 86400)]);
        try {
            Cache::sweep('maintenance');
        } catch (\Throwable $e) {
        }
        $msg = $n . ' file(s), ' . round($freed / 1024) . ' KB';
        self::log(null, 'cleanup', t('mt.cleanup_title'), 'ok', $msg, null, Repo::uid() ?: 0);
        return $msg;
    }
}
