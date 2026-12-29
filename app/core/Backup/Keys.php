<?php
declare(strict_types=1);

namespace App\Core\Backup;

use App\Core\Secret;

/**
 * Mat khau ma hoa ban sao luu. Luu trong storage/.backupkeys (ma hoa bang .appkey), khong nam trong CSDL
 * nen phuc hoi CSDL cu khong lam mat; giu ca mat khau cu de doc duoc cac ban sao luu truoc do.
 */
final class Keys
{
    private static function file(): string
    {
        return BASE_PATH . '/storage/.backupkeys';
    }

    /** @return array{current:string,ring:string[]} */
    public static function load(): array
    {
        $raw = is_file(self::file()) ? Secret::decrypt((string) file_get_contents(self::file())) : '';
        $d = $raw === '' ? null : json_decode($raw, true);
        if (is_file(self::file()) && !is_array($d)) {
            // khong am tham chuyen sang ban sao luu khong ma hoa
            throw new \RuntimeException('Cannot read storage/.backupkeys (.appkey changed?)');
        }
        return is_array($d) ? $d : ['current' => '', 'ring' => []];
    }

    public static function save(array $d): void
    {
        if (file_put_contents(self::file(), Secret::encrypt((string) json_encode($d)), LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write storage/.backupkeys');
        }
        @chmod(self::file(), 0600);
    }

    public static function exists(): bool
    {
        return is_file(self::file());
    }

    public static function current(): string
    {
        return (string) self::load()['current'];
    }

    public static function add(string $password): void
    {
        $d = self::load();
        if ($password !== '' && !in_array($password, $d['ring'], true)) {
            $d['ring'][] = $password;
            self::save($d);
        }
    }

    public static function set(string $password): void
    {
        self::add($password);
        self::save(['current' => $password] + self::load());
    }

    public static function disable(): void
    {
        self::save(['current' => ''] + self::load());
    }
}
