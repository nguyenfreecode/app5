<?php
/**
 * Khai bao khong gian bo nho dem (sys_cache). Moi ns:
 *  label  : khoa dich ten      ttl : thoi gian luu mac dinh (giay, 0 = khong het han)
 *  tables : khi cac bang nay bi INSERT/UPDATE/DELETE (qua Repo) thi ns tu dong bi xoa
 *  warm   : callable nap truoc du lieu (tuy chon)      driver : 'lang' = do Lang quan ly (chi xem/xoa)
 * Module moi chi can them 1 muc va dung \App\Core\Cache\Cache::remember('ten_ns', 'khoa', fn() => ...).
 */
return [
    'settings' => ['label' => 'cache.ns.settings', 'ttl' => 600, 'tables' => ['sys_user_settings'], 'warm' => [\App\Core\Auth::class, 'loadSettings']],
    'sys_config' => ['label' => 'cache.ns.sys_config', 'ttl' => 600, 'tables' => ['sys_config_params', 'sys_config_values']],
    'sys_masterdata' => ['label' => 'cache.ns.sys_masterdata', 'ttl' => 600, 'tables' => ['sys_masterdata_catalogs', 'sys_masterdata_items', 'sys_masterdata_item_names', 'sys_masterdata_reltypes', 'sys_masterdata_relations']],
    'acl' => ['label' => 'cache.ns.acl', 'ttl' => 300, 'tables' => ['sys_acl_user_roles', 'sys_acl_roles', 'sys_acl_role_permissions', 'sys_acl_permissions', 'sys_org_nodes']],
    'report' => ['label' => 'cache.ns.report', 'ttl' => 120, 'tables' => []],
    'lang' => ['label' => 'cache.ns.lang', 'ttl' => 0, 'tables' => [], 'driver' => 'lang', 'warm' => null],
    'app' => ['label' => 'cache.ns.app', 'ttl' => 300, 'tables' => []],
];
