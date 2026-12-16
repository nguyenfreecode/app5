<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $s = di('session');
        $t = $s->get('csrf');
        if (!$t) {
            $t = bin2hex(random_bytes(24));
            $s->set('csrf', $t);
        }
        return $t;
    }

    public static function valid(): bool
    {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($sent) && hash_equals(self::token(), $sent);
    }
}
