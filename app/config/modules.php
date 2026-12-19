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
    'sys006' => [
        'icon' => 'bi-diagram-2', 'label' => 'module.sys006',
        'items' => [
            ['func' => 'workflows', 'url' => 'sys006/workflows', 'label' => 'menu.workflows', 'icon' => 'bi-bezier2',        'actions' => $crud],
            ['func' => 'instances', 'url' => 'sys006/instances', 'label' => 'menu.instances', 'icon' => 'bi-play-circle',   'actions' => ['view', 'add', 'delete']],
            ['func' => 'tasks',     'url' => 'sys006/tasks',     'label' => 'menu.tasks',     'icon' => 'bi-list-check',    'actions' => ['view', 'edit']],
        ],
    ],
    'sys007' => [
        'icon' => 'bi-patch-check', 'label' => 'module.sys007',
        'items' => [
            ['func' => 'policies', 'url' => 'sys007/policies', 'label' => 'menu.policies', 'icon' => 'bi-sliders2',     'actions' => $crud],
            ['func' => 'requests', 'url' => 'sys007/requests', 'label' => 'menu.requests', 'icon' => 'bi-envelope-check', 'actions' => ['view', 'add', 'edit', 'delete', 'approve']],
        ],
    ],
    'sys008' => [
        'icon' => 'bi-bell', 'label' => 'module.sys008',
        'items' => [
            ['func' => 'notifications', 'url' => 'sys008/notifications', 'label' => 'menu.notifications', 'icon' => 'bi-megaphone', 'actions' => ['view', 'add', 'delete']],
        ],
    ],
    'sys009' => [
        'icon' => 'bi-123', 'label' => 'module.sys009',
        'items' => [
            ['func' => 'rules',  'url' => 'sys009/rules',  'label' => 'menu.numbering_rules', 'icon' => 'bi-sort-numeric-down', 'actions' => $crud],
            ['func' => 'issued', 'url' => 'sys009/issued', 'label' => 'menu.numbering_issued', 'icon' => 'bi-journal-check',     'actions' => ['view', 'add']],
        ],
    ],
    'sys010' => [
        'icon' => 'bi-folder2-open', 'label' => 'module.sys010',
        'items' => [
            ['func' => 'files', 'url' => 'sys010/files', 'label' => 'menu.files',      'icon' => 'bi-files',       'actions' => $crud],
            ['func' => 'types', 'url' => 'sys010/types', 'label' => 'menu.file_types', 'icon' => 'bi-file-earmark-check', 'actions' => $crud],
        ],
    ],
    'sys011' => [
        'icon' => 'bi-file-earmark-text', 'label' => 'module.sys011',
        'items' => [
            ['func' => 'documents',  'url' => 'sys011/documents',  'label' => 'menu.documents',      'icon' => 'bi-file-earmark-richtext', 'actions' => ['view', 'add', 'edit', 'delete', 'approve']],
            ['func' => 'categories', 'url' => 'sys011/categories', 'label' => 'menu.doc_categories', 'icon' => 'bi-tags',                      'actions' => $crud],
        ],
    ],
    'sys012' => [
        'icon' => 'bi-arrow-left-right', 'label' => 'module.sys012',
        'items' => [
            ['func' => 'imports', 'url' => 'sys012/imports', 'label' => 'menu.imports', 'icon' => 'bi-box-arrow-in-down', 'actions' => ['view', 'add', 'edit', 'delete']],
            ['func' => 'exports', 'url' => 'sys012/exports', 'label' => 'menu.exports', 'icon' => 'bi-box-arrow-up',      'actions' => ['view', 'add', 'delete']],
        ],
    ],
    'sys013' => [
        'icon' => 'bi-envelope-at', 'label' => 'module.sys013',
        'items' => [
            ['func' => 'accounts',  'url' => 'sys013/accounts',  'label' => 'menu.mail_accounts',  'icon' => 'bi-hdd-network',   'actions' => $crud],
            ['func' => 'templates', 'url' => 'sys013/templates', 'label' => 'menu.mail_templates', 'icon' => 'bi-file-earmark-code', 'actions' => $crud],
            ['func' => 'messages',  'url' => 'sys013/messages',  'label' => 'menu.mail_messages',  'icon' => 'bi-inbox',         'actions' => ['view', 'edit']],
            ['func' => 'batches',   'url' => 'sys013/batches',   'label' => 'menu.mail_batches',   'icon' => 'bi-envelope-paper', 'actions' => ['view', 'add', 'edit']],
            ['func' => 'settings',  'url' => 'sys013/settings',  'label' => 'menu.mail_settings',  'icon' => 'bi-sliders',       'actions' => ['view', 'edit']],
        ],
    ],
    'sys014' => [
        'icon' => 'bi-safe', 'label' => 'module.sys014',
        'items' => [
            ['func' => 'backups',   'url' => 'sys014/backups',   'label' => 'menu.backups',          'icon' => 'bi-archive',     'actions' => ['view', 'add', 'edit', 'delete']],
            ['func' => 'schedules', 'url' => 'sys014/schedules', 'label' => 'menu.backup_schedules', 'icon' => 'bi-alarm',       'actions' => $crud],
            ['func' => 'restores',  'url' => 'sys014/restores',  'label' => 'menu.restores',         'icon' => 'bi-clock-history', 'actions' => ['view', 'add']],
        ],
    ],
    'sys015' => [
        'icon' => 'bi-heart-pulse', 'label' => 'module.sys015',
        'items' => [
            ['func' => 'dashboard',   'url' => 'sys015/dashboard',   'label' => 'menu.mon_dashboard',   'icon' => 'bi-speedometer2', 'actions' => ['view']],
            ['func' => 'incidents',   'url' => 'sys015/incidents',   'label' => 'menu.mon_incidents',   'icon' => 'bi-exclamation-octagon', 'actions' => ['view', 'edit', 'delete']],
            ['func' => 'performance', 'url' => 'sys015/performance', 'label' => 'menu.mon_performance', 'icon' => 'bi-stopwatch', 'actions' => ['view']],
            ['func' => 'history',     'url' => 'sys015/history',     'label' => 'menu.mon_history',     'icon' => 'bi-graph-up', 'actions' => ['view']],
            ['func' => 'checks',      'url' => 'sys015/checks',      'label' => 'menu.mon_checks',      'icon' => 'bi-check2-circle', 'actions' => ['view', 'edit']],
            ['func' => 'settings',    'url' => 'sys015/settings',    'label' => 'menu.mon_settings',    'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys016' => [
        'icon' => 'bi-search', 'label' => 'module.sys016',
        'items' => [
            ['func' => 'search',   'url' => 'sys016/search',  'label' => 'menu.search_page',     'icon' => 'bi-search', 'actions' => ['view']],
            ['func' => 'saved',    'url' => 'sys016/saved',   'label' => 'menu.search_saved',    'icon' => 'bi-bookmark-star', 'actions' => ['view', 'add', 'delete']],
            ['func' => 'sources',  'url' => 'sys016/sources', 'label' => 'menu.search_sources',  'icon' => 'bi-database-gear', 'actions' => ['view', 'edit']],
            ['func' => 'logs',     'url' => 'sys016/logs',    'label' => 'menu.search_logs',     'icon' => 'bi-journal-check', 'actions' => ['view']],
            ['func' => 'settings', 'url' => 'sys016/settings', 'label' => 'menu.search_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys017' => [
        'icon' => 'bi-lightning-charge', 'label' => 'module.sys017',
        'items' => [
            ['func' => 'dashboard',  'url' => 'sys017/dashboard',  'label' => 'menu.cache_dashboard',  'icon' => 'bi-speedometer', 'actions' => ['view', 'delete']],
            ['func' => 'namespaces', 'url' => 'sys017/namespaces', 'label' => 'menu.cache_namespaces', 'icon' => 'bi-collection', 'actions' => $crud],
            ['func' => 'entries',    'url' => 'sys017/entries',    'label' => 'menu.cache_entries',    'icon' => 'bi-list-ul', 'actions' => ['view', 'delete']],
            ['func' => 'rules',      'url' => 'sys017/rules',      'label' => 'menu.cache_rules',      'icon' => 'bi-arrow-repeat', 'actions' => $crud],
            ['func' => 'logs',       'url' => 'sys017/logs',       'label' => 'menu.cache_logs',       'icon' => 'bi-journal-check', 'actions' => ['view']],
            ['func' => 'settings',   'url' => 'sys017/settings',   'label' => 'menu.cache_settings',   'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys018' => [
        'icon' => 'bi-bar-chart-line', 'label' => 'module.sys018',
        'items' => [
            ['func' => 'reports',  'url' => 'sys018/reports',  'label' => 'menu.rpt_reports',  'icon' => 'bi-file-earmark-bar-graph', 'actions' => $crud],
            ['func' => 'history',  'url' => 'sys018/history',  'label' => 'menu.rpt_history',  'icon' => 'bi-clock-history', 'actions' => ['view', 'delete']],
            ['func' => 'settings', 'url' => 'sys018/settings', 'label' => 'menu.rpt_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
];
