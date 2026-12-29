<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Di\Di;

/** Xac thuc: phien dang nhap luu o sys_user_sessions (co han, co the thu hoi), chinh sach LAN/Internet theo tai khoan. */
final class Auth
{
    private ?array $user = null;
    private bool $checked = false;
    public string $denyReason = '';

    public static function setting(string $key, string $default = ''): string
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                $cache = self::loadSettings();
            } catch (\Throwable $e) {
            }
        }
        return $cache[$key] ?? $default;
    }

    /** Toan bo cau hinh (qua Cache ns 'settings'; tu xoa khi bang sys_user_settings thay doi). */
    public static function loadSettings(): array
    {
        return \App\Core\Cache\Cache::remember('settings', 'all', fn() => array_column(Repo::all('SELECT setting_key, setting_value FROM sys_user_settings'), 'setting_value', 'setting_key'));
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $trusted = Di::getDefault()->getShared('config')['trusted_proxies'] ?? [];
        if ($trusted && in_array($ip, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // doc tu phai sang trai: phan ben trai do client tu gui, chi proxy tin cay noi them vao ben phai
            foreach (array_reverse(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])) as $hop) {
                $hop = trim($hop);
                if (!filter_var($hop, FILTER_VALIDATE_IP)) {
                    break;
                }
                $ip = $hop;
                if (!in_array($hop, $trusted, true)) {
                    break;
                }
            }
        }
        return $ip;
    }

    /** true neu IP thuoc mang noi bo / loopback. */
    public static function isLan(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /** Chay thay mat nguoi dung (API key, tac vu nen): dat user hien tai va nap lai quyen. */
    public function actAs(int $uid): bool
    {
        $u = Repo::one("SELECT * FROM sys_user_users WHERE id = ? AND deleted_at IS NULL AND status = 'active'", [$uid]);
        $this->user = $u ?: null;
        $this->checked = true;
        di('acl')->reset();
        return $u !== null;
    }

    /** Chay $fn voi tu cach nguoi dung $uid roi khoi phuc nguoi dung hien tai. */
    public function withUser(int $uid, callable $fn)
    {
        $prev = [$this->user, $this->checked];
        try {
            if (!$this->actAs($uid)) {
                throw new \RuntimeException('int.err.run_as');
            }
            return $fn();
        } finally {
            [$this->user, $this->checked] = $prev;
            di('acl')->reset();
        }
    }

    public function id(): ?int
    {
        $u = $this->user();
        return $u ? (int) $u['id'] : null;
    }

    public function user(): ?array
    {
        if (!$this->checked) {
            $this->check();
        }
        return $this->user;
    }

    /** Kiem tra phien hien tai con hieu luc khong (cache theo request). */
    public function check(): bool
    {
        if ($this->checked) {
            return $this->user !== null;
        }
        $this->checked = true;
        $session = Di::getDefault()->getShared('session');
        $token = (string) $session->get('auth_token', '');
        if ($token === '') {
            return false;
        }
        try {
            $s = Repo::one('SELECT * FROM sys_user_sessions WHERE session_token = ?', [$token]);
        } catch (\Throwable $e) {
            return false;
        }
        $now = Repo::now();
        if (!$s || $s['revoked_at'] !== null || $s['expires_at'] < $now) {
            $this->denyReason = $s && $s['revoked_at'] !== null ? 'revoked' : 'expired';
            $session->remove('auth_token');
            return false;
        }
        $u = Repo::one('SELECT * FROM sys_user_users WHERE id = ? AND deleted_at IS NULL', [$s['user_id']]);
        if (!$u || $u['status'] !== 'active') {
            $this->denyReason = 'locked';
            $session->remove('auth_token');
            return false;
        }
        // tai khoan Internet: phien co thoi han tuyet doi, khong gia han mai theo hoat dong
        $hours = (int) \App\Core\Security\Sec::setting('internet_session_hours');
        if ((int) $u['allow_internet'] && $hours > 0 && strtotime((string) $s['created_at']) < time() - $hours * 3600) {
            $this->denyReason = 'expired';
            $session->remove('auth_token');
            return false;
        }
        if (!(int) $u['allow_internet'] && !self::isLan(self::clientIp())) {
            $this->denyReason = 'internet';
            return false;
        }
        $this->user = $u;
        // gia han phien (sliding), ghi toi da 1 lan/phut
        if (strtotime($now) - strtotime($s['last_activity']) > 60) {
            $minutes = max(5, (int) self::setting('session_lifetime_minutes', '120'));
            Repo::exec('UPDATE sys_user_sessions SET last_activity = ?, expires_at = ? WHERE id = ?',
                [$now, date('Y-m-d H:i:s', time() + $minutes * 60), $s['id']]);
        }
        return true;
    }

    /** Thiet lap phien sau khi xac thuc thanh cong. */
    public function login(array $user): void
    {
        $session = Di::getDefault()->getShared('session');
        $session->regenerateId();
        $token = bin2hex(random_bytes(32));
        $minutes = max(5, (int) self::setting('session_lifetime_minutes', '120'));
        $now = Repo::now();
        Repo::insert('sys_user_sessions', [
            'user_id' => $user['id'], 'session_token' => $token, 'ip' => self::clientIp(),
            'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'created_at' => $now, 'last_activity' => $now,
            'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60),
        ], false, false);
        $session->set('auth_token', $token);
        $session->set('acl_cache', null);
        $this->user = $user;
        $this->checked = true;
        \App\Core\Security\Sec::afterLogin($user);
    }

    public function logout(): void
    {
        $session = Di::getDefault()->getShared('session');
        $token = (string) $session->get('auth_token', '');
        if ($token !== '') {
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE session_token = ? AND revoked_at IS NULL',
                [Repo::now(), $this->id(), $token]);
        }
        $lang = $session->get('lang');
        $session->destroy();
        $session->start();
        if ($lang) {
            $session->set('lang', $lang);
        }
        $this->user = null;
    }

    /** "Password@123456", "Qwerty123456"...: tu pho bien kem so / ky hieu, hoac qua it ky tu khac nhau. */
    private static function isCommonPassword(string $plain): bool
    {
        $word = (string) preg_replace('/[^a-z]/', '', strtr(strtolower($plain), ['@' => 'a', '$' => 's']));
        $common = ['password', 'passw', 'pass', 'pwd', 'matkhau', 'qwerty', 'qwertyuiop', 'asdfgh', 'abc', 'abcd', 'abcdef', 'admin', 'administrator', 'root', 'user', 'test',
            'welcome', 'letmein', 'iloveyou', 'monkey', 'dragon', 'football', 'master', 'login', 'changeme', 'company', 'vietnam', 'anhyeuem', 'app', 'erp'];
        $core = (string) preg_replace('/^[^a-z]+|[^a-z]+$/', '', strtolower($plain));
        return in_array($word, $common, true) || in_array($core, $common, true) || count(array_unique(str_split($plain))) < 5;
    }

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /** Kiem tra do manh mat khau theo cau hinh; tra ve ma loi dich hoac null neu hop le. */
    public static function passwordError(string $plain, ?int $uid = null, bool $internet = false): ?string
    {
        $min = max(6, (int) self::setting('password_min_length', '8'));
        // tai khoan duoc truy cap tu Internet: dai hon va khong dung mat khau pho bien
        $internet = $internet || ($uid && (int) Repo::val('SELECT allow_internet FROM sys_user_users WHERE id = ?', [$uid]));
        if ($internet) {
            $min = max($min, (int) \App\Core\Security\Sec::setting('internet_pw_min'));
            if (self::isCommonPassword($plain)) {
                return t('msg.password_common');
            }
        }
        if (mb_strlen($plain) < $min) {
            return t('msg.password_too_short', ['min' => $min]);
        }
        if (!preg_match('/[A-Za-z]/', $plain) || !preg_match('/\d/', $plain)) {
            return t('msg.password_weak');
        }
        return \App\Core\Security\Sec::passwordError($plain, $uid);
    }
}
