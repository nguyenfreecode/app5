<?php
declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Repo;
use App\Core\Secret;

/** Xac thuc hai lop theo RFC 6238 (SHA-1, 30 giay, 6 so), tinh tai cho, khong can Internet. */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const STEP = 30;
    private const WINDOW = 1;   // chap nhan lech dong ho +-30 giay
    public const RECOVERY_COUNT = 10;

    public static function enabled(array $user): bool
    {
        return !empty($user['totp_enabled_at']);
    }

    /** Bat buoc voi tai khoan duoc truy cap tu Internet va moi tai khoan quan tri (super, quan ly tai khoan / vai tro / thiet lap). */
    public static function required(array $user): bool
    {
        if ((int) $user['allow_internet']) {
            return true;
        }
        $acl = di('acl');
        if ($acl->isSuper()) {
            return true;
        }
        foreach (['sys_user.users.add', 'sys_user.users.edit', 'sys_user.settings.edit', 'sys_acl.roles.edit', 'sys_acl.userroles.edit'] as $code) {
            if ($acl->can($code)) {
                return true;
            }
        }
        return false;
    }

    /** Khoa 160 bit dang Base32 (32 ky tu). */
    public static function newSecret(): string
    {
        $s = '';
        for ($i = 0; $i < 32; $i++) {
            $s .= self::ALPHABET[random_int(0, 31)];
        }
        return $s;
    }

    private static function decode(string $base32): string
    {
        $bits = '';
        foreach (str_split(strtoupper($base32)) as $c) {
            $v = strpos(self::ALPHABET, $c);
            if ($v !== false) {
                $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
            }
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr((int) bindec($byte));
            }
        }
        return $out;
    }

    public static function code(string $secret, int $step, int $digits = 6): string
    {
        $h = hash_hmac('sha1', pack('J', $step), self::decode($secret), true);
        $o = ord($h[19]) & 0x0F;
        $n = unpack('N', substr($h, $o, 4))[1] & 0x7FFFFFFF;
        return str_pad((string) ($n % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    /** Buoc thoi gian khop voi ma (phai lon hon $lastStep de ma khong dung lai duoc), null neu sai. */
    public static function match(string $secret, string $code, ?int $lastStep = null, ?int $now = null): ?int
    {
        if ($secret === '' || !preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $t = intdiv($now ?? time(), self::STEP);
        for ($s = $t - self::WINDOW; $s <= $t + self::WINDOW; $s++) {
            if (($lastStep === null || $s > $lastStep) && hash_equals(self::code($secret, $s), $code)) {
                return $s;
            }
        }
        return null;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    }

    private static function hashRecovery(string $code): string
    {
        return hash('sha256', strtolower(str_replace('-', '', $code)));
    }

    /** Kiem tra va TIEU THU mot ma: ma 6 so tu ung dung hoac ma du phong. */
    public static function consume(array $user, string $input): bool
    {
        $input = (string) preg_replace('/\s+/', '', $input);
        if (preg_match('/^\d{6}$/', $input)) {
            $last = $user['totp_last_step'] === null ? null : (int) $user['totp_last_step'];
            $step = self::match(Secret::decrypt($user['totp_secret_enc']), $input, $last);
            // dieu kien trong UPDATE: hai yeu cau song song khong dung chung duoc mot ma
            return $step !== null && Repo::affected('UPDATE sys_user_users SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)', [$step, $user['id'], $step]) === 1;
        }
        return $input !== '' && Repo::affected('UPDATE sys_user_recovery_codes SET used_at = ? WHERE user_id = ? AND code_hash = ? AND used_at IS NULL',
            [Repo::now(), $user['id'], self::hashRecovery($input)]) === 1;
    }

    /** @return string[] ma du phong moi (chi hien mot lan, CSDL chi luu ban bam) */
    public static function newRecoveryCodes(int $uid): array
    {
        Repo::exec('DELETE FROM sys_user_recovery_codes WHERE user_id = ?', [$uid]);
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_COUNT; $i++) {
            $c = bin2hex(random_bytes(6));
            $codes[] = substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4);
            Repo::exec('INSERT INTO sys_user_recovery_codes (user_id, code_hash, created_at) VALUES (?,?,?)', [$uid, self::hashRecovery($c), Repo::now()]);
        }
        return $codes;
    }

    public static function codesLeft(int $uid): int
    {
        return (int) Repo::val('SELECT COUNT(*) FROM sys_user_recovery_codes WHERE user_id = ? AND used_at IS NULL', [$uid]);
    }

    /** @return string[] ma du phong */
    public static function enable(int $uid, string $secret, int $step): array
    {
        return Repo::tx(function () use ($uid, $secret, $step) {
            Repo::update('sys_user_users', $uid, ['totp_secret_enc' => Secret::encrypt($secret), 'totp_enabled_at' => Repo::now(), 'totp_last_step' => $step]);
            return self::newRecoveryCodes($uid);
        });
    }

    public static function disable(int $uid): void
    {
        Repo::tx(function () use ($uid) {
            Repo::update('sys_user_users', $uid, ['totp_secret_enc' => null, 'totp_enabled_at' => null, 'totp_last_step' => null]);
            Repo::exec('DELETE FROM sys_user_recovery_codes WHERE user_id = ?', [$uid]);
        });
    }
}
