<?php
/**
 * Khai bao khong gian bo nho dem (sys017). Moi ns:
 *  label  : khoa dich ten      ttl : thoi gian luu mac dinh (giay, 0 = khong het han)
 *  tables : khi cac bang nay bi INSERT/UPDATE/DELETE (qua Repo) thi ns tu dong bi xoa
 *  warm   : callable nap truoc du lieu (tuy chon)      driver : 'lang' = do Lang quan ly (chi xem/xoa)
 * Module moi chi can them 1 muc va dung \App\Core\Cache\Cache::remember('ten_ns', 'khoa', fn() => ...).
 */
return [
    'settings' => ['label' => 'cache.ns.settings', 'ttl' => 600, 'tables' => ['sys003settings'], 'warm' => [\App\Core\Auth::class, 'loadSettings']],
    'acl' => ['label' => 'cache.ns.acl', 'ttl' => 300, 'tables' => ['sys004user_roles', 'sys004roles', 'sys004role_permissions', 'sys004permissions', 'sys002nodes']],
    'report' => ['label' => 'cache.ns.report', 'ttl' => 120, 'tables' => []],
    'lang' => ['label' => 'cache.ns.lang', 'ttl' => 0, 'tables' => [], 'driver' => 'lang', 'warm' => null],
    'app' => ['label' => 'cache.ns.app', 'ttl' => 300, 'tables' => []],
];
