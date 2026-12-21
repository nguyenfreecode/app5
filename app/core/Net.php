<?php
declare(strict_types=1);

namespace App\Core;

final class Net
{
    /** IP co thuoc CIDR (hoac IP don) khong; ho tro IPv4/IPv6. */
    public static function inCidr(string $ip, string $cidr): bool
    {
        $cidr = trim($cidr);
        [$net, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
        $a = @inet_pton($ip);
        $b = @inet_pton((string) $net);
        if ($a === false || $b === false || strlen($a) !== strlen($b)) {
            return false;
        }
        $max = strlen($a) * 8;
        $bits = $bits === null || $bits === '' ? $max : max(0, min($max, (int) $bits));
        $bytes = intdiv($bits, 8);
        if ($bytes && substr($a, 0, $bytes) !== substr($b, 0, $bytes)) {
            return false;
        }
        $rem = $bits % 8;
        if ($rem) {
            $mask = (0xFF << (8 - $rem)) & 0xFF;
            return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
        }
        return true;
    }

    public static function validCidr(string $c): bool
    {
        $c = trim($c);
        [$net, $bits] = array_pad(explode('/', $c, 2), 2, null);
        if (!filter_var($net, FILTER_VALIDATE_IP)) {
            return false;
        }
        if ($bits === null) {
            return true;
        }
        $max = str_contains((string) $net, ':') ? 128 : 32;
        return ctype_digit($bits) && (int) $bits <= $max;
    }

    public static function anyCidr(string $ip, string $list): bool
    {
        foreach (preg_split('/[\s,;]+/', $list, -1, PREG_SPLIT_NO_EMPTY) as $c) {
            if (self::inCidr($ip, $c)) {
                return true;
            }
        }
        return false;
    }
}
