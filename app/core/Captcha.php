<?php
declare(strict_types=1);

namespace App\Core;

/** CAPTCHA anh tu sinh bang GD - khong can dich vu Internet. */
final class Captcha
{
    public static function available(): bool
    {
        return function_exists('imagecreatetruecolor') && function_exists('imagepng');
    }

    public static function enabled(): bool
    {
        return self::available() && Auth::setting('captcha_enabled', '1') === '1';
    }

    public static function render(): void
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        di('session')->set('captcha', ['h' => hash('sha256', $code . session_id()), 't' => time()]);

        $w = 150; $h = 46;
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 245, 247, 250));
        for ($i = 0; $i < 7; $i++) {
            imageline($im, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h),
                imagecolorallocate($im, random_int(150, 210), random_int(150, 210), random_int(150, 210)));
        }
        for ($i = 0; $i < 5; $i++) {
            $color = imagecolorallocate($im, random_int(20, 110), random_int(20, 110), random_int(20, 110));
            // font GD tich hop (khong can file .ttf): ve moi ky tu phong to 2x
            $tmp = imagecreatetruecolor(10, 16);
            $bg = imagecolorallocate($tmp, 245, 247, 250);
            imagefilledrectangle($tmp, 0, 0, 10, 16, $bg);
            imagestring($tmp, 5, 1, 0, $code[$i], $color);
            imagecopyresampled($im, $tmp, 10 + $i * 27, random_int(2, 8), 0, 0, 24, 36, 10, 16);
            imagedestroy($tmp);
        }
        for ($i = 0; $i < 120; $i++) {
            imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($im, 120, 120, 120));
        }
        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        imagepng($im);
        imagedestroy($im);
    }

    public static function check(string $input): bool
    {
        $s = di('session');
        $c = $s->get('captcha');
        $s->remove('captcha'); // dung 1 lan
        if (!is_array($c) || time() - (int) $c['t'] > 300) {
            return false;
        }
        return hash_equals($c['h'], hash('sha256', strtoupper(trim($input)) . session_id()));
    }
}
