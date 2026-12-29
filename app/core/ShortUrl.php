<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dich vu 'url': rut gon duong dan cua controller chinh (app/config/shorturls.php). Menu, quyen va duong dan luu
 * trong CSDL van dung dang day du module/controller; chi URL hien ra la ngan.
 */
final class ShortUrl extends \Phalcon\Mvc\Url
{
    /** @return array<string,string> module => controller chinh */
    public static function map(): array
    {
        static $map = null;
        return $map ??= require APP_PATH . '/config/shorturls.php';
    }

    /** Ten cac controller cua module: doan URL trung ten nay la controller, khong phai action cua controller chinh. */
    public static function controllers(string $module): array
    {
        static $cache = [];
        return $cache[$module] ??= array_map(
            fn($f) => strtolower(basename($f, 'Controller.php')),
            glob(APP_PATH . "/modules/$module/Controllers/*Controller.php") ?: []
        );
    }

    public static function shorten(string $path): string
    {
        if (!preg_match('#^([a-z0-9_]+)/([a-z0-9_-]+)(?:/([^?\#]*))?([?\#].*)?$#D', $path, $m)) {
            return $path;
        }
        [, $module, $controller] = $m;
        $rest = trim($m[3] ?? '', '/');
        if ((self::map()[$module] ?? null) !== $controller) {
            return $path;
        }
        $action = explode('/', $rest)[0];
        if ($action !== '' && in_array($action, self::controllers($module), true)) {
            return $path;                       // action trung ten controller khac: giu dang day du
        }
        if ($action === 'index' && $rest === 'index') {
            $rest = '';
        }
        return $module . ($rest === '' ? '' : '/' . $rest) . ($m[4] ?? '');
    }

    public function get($uri = null, $arguments = null, ?bool $local = null, $baseUri = null, bool $replaceArgs = false): string
    {
        if (is_string($uri) && $local !== false) {
            $uri = self::shorten($uri);
        }
        return parent::get($uri, $arguments, $local, $baseUri, $replaceArgs);
    }
}
