<?php
// Dang ky module / chuc nang: dung cho menu, ma tran phan quyen va dong bo permission.
// Them module moi (vd bsn001) chi can khai bao them o day, roi bam "Dong bo quyen" o sys004.
// 'actions' : cac thao tac co the phan quyen cho chuc nang do.
$crud = ['view', 'add', 'edit', 'delete'];
return [
    'sys001' => [
        'icon' => 'bi-translate', 'label' => 'module.sys001',
        'items' => [
            ['func' => 'languages',    'url' => 'sys001/languages',    'label' => 'menu.languages',    'icon' => 'bi-flag',     'actions' => $crud],
            ['func' => 'translations', 'url' => 'sys001/translations', 'label' => 'menu.translations', 'icon' => 'bi-fonts',    'actions' => $crud],
        ],
    ],
    'sys002' => [
        'icon' => 'bi-diagram-3', 'label' => 'module.sys002',
        'items' => [
            ['func' => 'nodes', 'url' => 'sys002/nodes', 'label' => 'menu.nodes', 'icon' => 'bi-building', 'actions' => $crud],
        ],
    ],
    'sys003' => [
        'icon' => 'bi-people', 'label' => 'module.sys003',
        'items' => [
            ['func' => 'users',    'url' => 'sys003/users',    'label' => 'menu.users',    'icon' => 'bi-person-badge', 'actions' => $crud],
            ['func' => 'sessions', 'url' => 'sys003/sessions', 'label' => 'menu.sessions', 'icon' => 'bi-hdd-network',   'actions' => ['view', 'delete']],
            ['func' => 'settings', 'url' => 'sys003/settings', 'label' => 'menu.settings', 'icon' => 'bi-sliders',      'actions' => ['view', 'edit']],
        ],
    ],
    'sys004' => [
        'icon' => 'bi-shield-lock', 'label' => 'module.sys004',
        'items' => [
            ['func' => 'roles',       'url' => 'sys004/roles',       'label' => 'menu.roles',       'icon' => 'bi-person-gear',   'actions' => $crud],
            ['func' => 'permissions', 'url' => 'sys004/permissions', 'label' => 'menu.permissions', 'icon' => 'bi-key',           'actions' => $crud],
            ['func' => 'userroles',   'url' => 'sys004/userroles',   'label' => 'menu.userroles',   'icon' => 'bi-person-check',  'actions' => $crud],
        ],
    ],
    'sys005' => [
        'icon' => 'bi-journal-text', 'label' => 'module.sys005',
        'items' => [
            ['func' => 'operations', 'url' => 'sys005/operations', 'label' => 'menu.operations', 'icon' => 'bi-activity',       'actions' => ['view']],
            ['func' => 'datalogs',   'url' => 'sys005/datalogs',   'label' => 'menu.datalogs',   'icon' => 'bi-clock-history', 'actions' => ['view']],
        ],
    ],
];
