<?php
declare(strict_types=1);

namespace App\Core;

/** Ma hoa doi xung bi mat luu trong CSDL (mat khau SMTP). Khoa sinh ngau nhien o storage/.appkey (ngoai web root, bi chan boi .htaccess). */
final class Secret
{
    private static function key(): string
    {
        $f = BASE_PATH . '/storage/.appkey';
        if (!is_file($f)) {
            @file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX);
            @chmod($f, 0600);
        }
        return hex2bin(trim((string) file_get_contents($f))) ?: random_bytes(32);
    }

    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $iv = random_bytes(12);
        $c = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1:' . base64_encode($iv . $tag . $c);
    }

    public static function decrypt(?string $enc): string
    {
        if (!$enc || !str_starts_with($enc, 'v1:')) {
            return '';
        }
        $raw = base64_decode(substr($enc, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $p === false ? '' : $p;
    }
}
