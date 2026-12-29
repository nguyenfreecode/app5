<?php
declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Auth;
use App\Core\Net;
use App\Core\Notify;
use App\Core\Repo;
use App\Core\Secret;

/** Chinh sach bao mat (sys_security): mat khau, IP, phien, phat hien bat thuong, ma hoa/xoay khoa. */
final class Sec
{
    public const DEFAULTS = [
        'pw_upper' => '0', 'pw_lower' => '0', 'pw_symbol' => '0', 'pw_expire_days' => '0', 'pw_history' => '0',
        'max_sessions' => '0', 'fail_burst' => '5', 'fail_window' => '10', 'new_ip_alert' => '1',
        'offhours_alert' => '0', 'offhours_start' => '22', 'offhours_end' => '5', 'mass_delete' => '20', 'alert_notify' => '1',
        'event_days' => '180',
        // chong do mat khau (ghi de bang dong cung ten trong sys_security_settings)
        'ip_fail_max' => '20', 'ip_fail_window' => '15', 'account_fail_max' => '20', 'ip_reset_max' => '10', 'internet_pw_min' => '12', 'internet_session_hours' => '12',
    ];
    private static array $set = [];

    public static function setting(string $k): string
    {
        if (!self::$set) {
            try {
                foreach (Repo::all('SELECT setting_key, setting_value FROM sys_security_settings') as $r) {
                    self::$set[$r['setting_key']] = (string) $r['setting_value'];
                }
            } catch (\Throwable $e) {
            }
            self::$set['_loaded'] = '1';
        }
        return self::$set[$k] ?? self::DEFAULTS[$k] ?? '';
    }

    /** Bo sung cho Auth::passwordError: do phuc tap, lich su mat khau. */
    public static function passwordError(string $plain, ?int $uid = null): ?string
    {
        if (self::setting('pw_upper') === '1' && !preg_match('/\p{Lu}/u', $plain)) {
            return t('sec.err.pw_upper');
        }
        if (self::setting('pw_lower') === '1' && !preg_match('/\p{Ll}/u', $plain)) {
            return t('sec.err.pw_lower');
        }
        if (self::setting('pw_symbol') === '1' && !preg_match('/[^\p{L}\p{N}]/u', $plain)) {
            return t('sec.err.pw_symbol');
        }
        $h = (int) self::setting('pw_history');
        if ($uid && $h > 0) {
            foreach (Repo::all('SELECT pw_hash FROM sys_security_password_history WHERE user_id = ? ORDER BY id DESC LIMIT ' . $h, [$uid]) as $r) {
                if (password_verify($plain, $r['pw_hash'])) {
                    return t('sec.err.pw_reuse', ['n' => $h]);
                }
            }
            $cur = Repo::val('SELECT password_hash FROM sys_user_users WHERE id = ?', [$uid]);
            if ($cur && password_verify($plain, (string) $cur)) {
                return t('sec.err.pw_reuse', ['n' => $h]);
            }
        }
        return null;
    }

    /** Ghi bam mat khau CU truoc khi doi (de chong dung lai). */
    public static function rememberPassword(int $uid): void
    {
        $h = (int) self::setting('pw_history');
        if ($h <= 0) {
            return;
        }
        $cur = Repo::val('SELECT password_hash FROM sys_user_users WHERE id = ?', [$uid]);
        if ($cur) {
            Repo::exec('INSERT INTO sys_security_password_history (user_id, pw_hash, created_at) VALUES (?,?,?)', [$uid, $cur, date('Y-m-d H:i:s')]);
            Repo::exec('DELETE FROM sys_security_password_history WHERE user_id = ? AND id NOT IN (SELECT id FROM (SELECT id FROM sys_security_password_history WHERE user_id = ? ORDER BY id DESC LIMIT ' . max(1, $h) . ') x)', [$uid, $uid]);
        }
    }

    /** Sau dang nhap: het han mat khau -> bat buoc doi; gioi han so phien dong thoi; canh bao IP la/ngoai gio. */
    public static function afterLogin(array $user, int $sessionTokenUser = 0): void
    {
        try {
            $uid = (int) $user['id'];
            $days = (int) self::setting('pw_expire_days');
            if ($days > 0 && !(int) $user['must_change_password'] && $user['password_changed_at'] && strtotime((string) $user['password_changed_at']) < time() - $days * 86400) {
                Repo::exec('UPDATE sys_user_users SET must_change_password = 1 WHERE id = ?', [$uid]);
                self::event('pw_expired', 'info', $uid, (string) $user['username'], 'sec.d.pw_expired', ['d' => $days]);
            }
            $max = (int) self::setting('max_sessions');
            if ($max > 0) {
                $rows = Repo::all('SELECT id FROM sys_user_sessions WHERE user_id = ? AND revoked_at IS NULL AND expires_at > ? ORDER BY id DESC', [$uid, date('Y-m-d H:i:s')]);
                foreach (array_slice($rows, $max) as $r) {
                    Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE id = ?', [date('Y-m-d H:i:s'), $uid, $r['id']]);
                }
            }
            $ip = Auth::clientIp();
            if (self::setting('new_ip_alert') === '1' && $ip !== '') {
                $seen = Repo::val('SELECT COUNT(*) FROM sys_user_login_history WHERE user_id = ? AND success = 1 AND ip = ? AND created_at < ?', [$uid, $ip, date('Y-m-d H:i:s', time() - 60)]);
                $any = Repo::val('SELECT COUNT(*) FROM sys_user_login_history WHERE user_id = ? AND success = 1 AND created_at < ?', [$uid, date('Y-m-d H:i:s', time() - 60)]);
                if ($any && !$seen) {
                    self::event('new_ip', 'warning', $uid, (string) $user['username'], 'sec.d.new_ip', ['ip' => $ip], 'newip:' . $uid . ':' . $ip);
                }
            }
            if (self::setting('offhours_alert') === '1') {
                $h = (int) date('G');
                $s = (int) self::setting('offhours_start');
                $e = (int) self::setting('offhours_end');
                $off = $s > $e ? ($h >= $s || $h < $e) : ($h >= $s && $h < $e);
                if ($off) {
                    self::event('off_hours', 'info', $uid, (string) $user['username'], 'sec.d.off_hours', ['t' => date('H:i')], 'off:' . $uid . ':' . date('Y-m-d'));
                }
            }
        } catch (\Throwable $e) {
            error_log('[sys_security] afterLogin: ' . $e->getMessage());
        }
    }

    /** Ghi su kien bao mat (chong trung theo $dedupe trong 1 gio) va thong bao cho quan tri neu bat. */
    public static function event(string $kind, string $sev, ?int $uid, ?string $username, string $detailKey, array $params = [], ?string $dedupe = null): void
    {
        if ($dedupe && Repo::val('SELECT COUNT(*) FROM sys_security_events WHERE dedupe_key = ? AND created_at > ?', [$dedupe, date('Y-m-d H:i:s', time() - 3600)])) {
            return;
        }
        $detail = $detailKey . '|' . json_encode($params, JSON_UNESCAPED_UNICODE);
        Repo::exec('INSERT INTO sys_security_events (kind, severity, user_id, username, ip, detail, dedupe_key, created_at) VALUES (?,?,?,?,?,?,?,?)',
            [$kind, $sev, $uid, $username !== null ? mb_substr($username, 0, 190) : null, Auth::clientIp(), mb_substr($detail, 0, 500), $dedupe ? mb_substr($dedupe, 0, 100) : null, date('Y-m-d H:i:s')]);
        if ($sev !== 'info' && self::setting('alert_notify') === '1') {
            try {
                $ids = array_map('intval', array_column(Repo::all("SELECT DISTINCT ur.user_id FROM sys_acl_user_roles ur JOIN sys_acl_roles r ON r.id = ur.role_id WHERE r.code = 'SUPER_ADMIN'"), 'user_id')) ?: [1];
                Notify::event($ids, 'sec.alert', ['kind' => t('sec.k.' . $kind), 'user' => (string) $username, 'detail' => self::detailText($detail)]);
            } catch (\Throwable $e) {
            }
        }
    }

    public static function detailText(string $detail): string
    {
        [$k, $p] = array_pad(explode('|', $detail, 2), 2, '[]');
        return str_starts_with($k, 'sec.') ? t($k, (array) json_decode($p, true)) : $detail;
    }

    /** Cron: quet nhat ky dang nhap/thao tac tim hanh vi bat thuong. */
    public static function scan(array $p = []): string
    {
        $n = 0;
        $win = max(1, (int) self::setting('fail_window'));
        $burst = max(2, (int) self::setting('fail_burst'));
        $since = date('Y-m-d H:i:s', time() - $win * 60);
        foreach (Repo::all('SELECT username, ip, COUNT(*) c FROM sys_user_login_history WHERE success = 0 AND created_at > ? GROUP BY username, ip HAVING c >= ?', [$since, $burst]) as $r) {
            self::event('fail_burst', 'critical', null, (string) $r['username'], 'sec.d.fail_burst', ['n' => $r['c'], 'm' => $win, 'ip' => $r['ip']], 'fb:' . $r['username'] . ':' . $r['ip']);
            $n++;
        }
        $md = (int) self::setting('mass_delete');
        if ($md > 0) {
            foreach (Repo::all("SELECT user_id, username, COUNT(*) c FROM sys_log_operation_logs WHERE operation_type = 'delete' AND created_at > ? GROUP BY user_id, username HAVING c >= ?", [date('Y-m-d H:i:s', time() - 600), $md]) as $r) {
                self::event('mass_delete', 'critical', (int) $r['user_id'], (string) $r['username'], 'sec.d.mass_delete', ['n' => $r['c']], 'md:' . $r['user_id']);
                $n++;
            }
        }
        Repo::exec('DELETE FROM sys_security_events WHERE created_at < ?', [date('Y-m-d H:i:s', time() - max(1, (int) self::setting('event_days')) * 86400)]);
        Repo::exec('DELETE FROM sys_security_password_history WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 5 * 365 * 86400)]);
        return $n . ' event(s)';
    }

    // ---- Chong do mat khau (dem tu sys_user_login_history) ----
    /**
     * Goi truoc khi xet mat khau. false = IP da sai qua nhieu lan (bat ke tai khoan nao), tu choi luon.
     * Khoa CSDL theo IP den het yeu cau de cac yeu cau song song khong cung lot qua nguong.
     */
    public static function loginSlot(string $ip, string $login): bool
    {
        if ((int) Repo::val('SELECT GET_LOCK(?, 5)', ['login:' . $ip]) !== 1) {
            return false;
        }
        $max = max(1, (int) self::setting('ip_fail_max'));
        $win = max(1, (int) self::setting('ip_fail_window'));
        $n = (int) Repo::val("SELECT COUNT(*) FROM sys_user_login_history WHERE ip = ? AND success = 0 AND reason IN ('bad_credentials','totp_failed','temp_locked','locked','internet_denied') AND created_at > ?",
            [$ip, date('Y-m-d H:i:s', time() - $win * 60)]);
        if ($n < $max) {
            return true;
        }
        self::event('fail_burst', 'critical', null, $login, 'sec.d.fail_burst', ['n' => $n, 'm' => $win, 'ip' => $ip], 'ipblk:' . $ip);
        return false;
    }

    /**
     * So lan sai mat khau / ma xac thuc cua tai khoan trong lock_minutes gan nhat (tu lan dang nhap dung / doi mat khau sau cung).
     * $ip != null: chi tinh rieng cap (tai khoan, IP).
     */
    public static function failCount(array $user, ?string $ip = null): int
    {
        $since = max(date('Y-m-d H:i:s', time() - max(1, (int) Auth::setting('lock_minutes', '15')) * 60), (string) ($user['password_changed_at'] ?? ''));
        $w = 'user_id = ?' . ($ip === null ? '' : ' AND ip = ?');
        $b = $ip === null ? [$user['id']] : [$user['id'], $ip];
        return (int) Repo::val("SELECT COUNT(*) FROM sys_user_login_history WHERE $w AND reason IN ('bad_credentials','totp_failed') AND created_at > ?
            AND id > COALESCE((SELECT MAX(id) FROM sys_user_login_history WHERE $w AND success = 1), 0)", array_merge($b, [$since], $b));
    }

    // ---- IP ----
    /** @return array{allow:string[],deny:string[]} */
    public static function ipRules(): array
    {
        return \App\Core\Cache\Cache::remember('app', 'sec_ip_rules', function () {
            $o = ['allow' => [], 'deny' => []];
            try {
                foreach (Repo::all('SELECT rule_type, cidr FROM sys_security_ip_rules WHERE enabled = 1 AND deleted_at IS NULL') as $r) {
                    $o[$r['rule_type']][] = $r['cidr'];
                }
            } catch (\Throwable $e) {
            }
            return $o;
        }, 60);
    }

    /** IP co duoc truy cap he thong khong. Loopback luon duoc phep (tranh tu khoa o may chu). */
    public static function ipAllowed(string $ip): bool
    {
        if ($ip === '' || $ip === '::1' || str_starts_with($ip, '127.')) {
            return true;
        }
        $r = self::ipRules();
        foreach ($r['deny'] as $c) {
            if (Net::inCidr($ip, $c)) {
                return false;
            }
        }
        if ($r['allow']) {
            foreach ($r['allow'] as $c) {
                if (Net::inCidr($ip, $c)) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }

    public static function forgetIp(): void
    {
        \App\Core\Cache\Cache::forget('app', 'sec_ip_rules');
    }

    // ---- Ma hoa ----
    /** Cac cot luu bi mat da ma hoa (bang, cot). */
    public const SECRET_COLS = [['sys_email_accounts', 'password_enc'], ['com_ai_models', 'api_key_enc'], ['sys_integration_connections', 'secret_enc'], ['sys_user_users', 'totp_secret_enc']];

    public static function inventory(): array
    {
        $o = [];
        foreach (self::SECRET_COLS as [$t, $c]) {
            try {
                $o[] = ['table' => $t, 'col' => $c, 'n' => (int) Repo::val("SELECT COUNT(*) FROM `$t` WHERE `$c` IS NOT NULL AND `$c` <> ''")];
            } catch (\Throwable $e) {
            }
        }
        return $o;
    }

    /** Xoay khoa ma hoa: giai ma bang khoa cu, ma hoa lai bang khoa moi (trong giao dich). @return int so ban ghi */
    public static function rotateKey(): int
    {
        $file = BASE_PATH . '/storage/.appkey';
        Secret::encrypt('x'); // dam bao khoa ton tai
        $old = (string) file_get_contents($file);
        $plain = [];
        foreach (self::SECRET_COLS as [$t, $c]) {
            foreach (Repo::all("SELECT id, `$c` AS v FROM `$t` WHERE `$c` IS NOT NULL AND `$c` <> ''") as $r) {
                $d = Secret::decrypt($r['v']);
                if ($d === '' ) {
                    continue;
                }
                $plain[] = [$t, $c, (int) $r['id'], $d];
            }
        }
        $backupKeys = \App\Core\Backup\Keys::exists() ? \App\Core\Backup\Keys::load() : null; // doc bang khoa cu
        @copy($file, $file . '.bak.' . date('YmdHis'));
        file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        @chmod($file, 0600);
        try {
            foreach ($plain as [$t, $c, $id, $d]) {
                Repo::exec("UPDATE `$t` SET `$c` = ? WHERE id = ?", [Secret::encrypt($d), $id]);
            }
            if ($backupKeys !== null) {
                \App\Core\Backup\Keys::save($backupKeys);
            }
        } catch (\Throwable $e) {
            file_put_contents($file, $old, LOCK_EX);
            throw $e;
        }
        return count($plain);
    }
}
