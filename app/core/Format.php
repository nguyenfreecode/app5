<?php
declare(strict_types=1);

namespace App\Core;

/** Dinh dang ngay thang, so, tien te theo ngon ngu hien tai (sys_lang_languages). */
final class Format
{
    private static function lang(): array
    {
        return di('lang')->current();
    }

    private static function ts($v): ?int
    {
        if ($v === null || $v === '' || $v === '0000-00-00 00:00:00') {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->getTimestamp();
        }
        if (is_int($v)) {
            return $v;
        }
        $t = strtotime((string) $v);
        return $t === false ? null : $t;
    }

    public static function date($v): string
    {
        $t = self::ts($v);
        return $t === null ? '' : date(Config::get('core.date_format', (string) self::lang()['date_format']), $t);
    }

    public static function datetime($v): string
    {
        $t = self::ts($v);
        if ($t === null) {
            return '';
        }
        $own = Config::get('core.date_format');   // rong = theo ngon ngu
        return date($own !== '' ? $own . ' H:i' : (string) self::lang()['datetime_format'], $t);
    }

    public static function number($v, ?int $decimals = null): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $l = self::lang();
        $decimals ??= is_numeric($v) && floor((float) $v) != (float) $v ? 2 : 0;
        return number_format((float) $v, $decimals, (string) $l['decimal_sep'], (string) $l['thousand_sep']);
    }

    public static function currency($v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $l = self::lang();
        $n = self::number($v, (int) $l['currency_decimals']);
        return $l['currency_position'] === 'before' ? $l['currency_symbol'] . $n : $n . ' ' . $l['currency_symbol'];
    }
}
