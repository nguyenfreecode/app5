<?php
declare(strict_types=1);

use Phalcon\Di\Di;

/** Cac ham tien ich dung trong view va controller. */

function di(string $service)
{
    return Di::getDefault()->getShared($service);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Dich theo ngon ngu hien tai. t('common.save'), t('msg.hello', ['name' => 'A']) */
function t(string $key, array $params = []): string
{
    return di('lang')->get($key, $params);
}

function url(string $path = ''): string
{
    return di('url')->get(ltrim($path, '/'));
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** O ma QR dung chung, ve o trinh duyet (assets/qrcode). $size: canh toi da, pixel. */
function qr_code(string $text, int $size = 220): string
{
    static $loaded = false;
    $html = '<div data-qr="' . e($text) . '" style="max-width:' . $size . 'px"></div>';
    if (!$loaded) {
        $loaded = true;
        $html .= '<script src="' . asset('qrcode/qrcode.js') . '" defer></script><script src="' . asset('qrcode/qr.js') . '" defer></script>';
    }
    return $html;
}

/** Kiem tra quyen o giao dien: can('sys_user.users.add') */
function can(string $code): bool
{
    return di('acl')->can($code);
}

function csrf_token(): string
{
    return \App\Core\Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Csrf::token()) . '">';
}

function fmt_date($v): string
{
    return \App\Core\Format::date($v);
}

function fmt_datetime($v): string
{
    return \App\Core\Format::datetime($v);
}

function fmt_number($v, ?int $decimals = null): string
{
    return \App\Core\Format::number($v, $decimals);
}

function fmt_money($v): string
{
    return \App\Core\Format::currency($v);
}

/** Giu lai gia tri tim kiem / loc trong query string khi chuyen trang. */
function qs(array $override = []): string
{
    $q = array_merge($_GET, $override);
    unset($q['_url']);
    return http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
}

/** Dung luong dang B/KB/MB ngan gon. */
function fmt_bytes(int $b): string
{
    return $b < 1024 ? $b . 'B' : ($b < 1048576 ? round($b / 1024) . 'KB' : round($b / 1048576) . 'MB');
}

/** "(thoi_gian_load ms|bo_nho_dung/bo_nho_cap)" */
function perf_stats(): string
{
    return '(' . round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000) . 'ms|'
        . fmt_bytes(memory_get_usage()) . '/' . fmt_bytes(memory_get_usage(true)) . ')';
}
