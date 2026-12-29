<?php
// Dang ky module / chuc nang: dung cho menu, ma tran phan quyen va dong bo permission.
// Them module moi (vd bsn001) chi can khai bao them o day, roi bam "Dong bo quyen" o sys_acl.
// 'actions' : cac thao tac co the phan quyen cho chuc nang do.
$crud = ['view', 'add', 'edit', 'delete'];
return [
    'sys_org' => [
        'icon' => 'bi-diagram-3', 'label' => 'module.sys_org',
        'items' => [
            ['func' => 'nodes', 'url' => 'sys_org/nodes', 'label' => 'menu.nodes', 'icon' => 'bi-building', 'actions' => $crud],
        ],
    ],
    'sys_user' => [
        'icon' => 'bi-people', 'label' => 'module.sys_user',
        'items' => [
            ['func' => 'users',    'url' => 'sys_user/users',    'label' => 'menu.users',    'icon' => 'bi-person-badge', 'actions' => $crud],
            ['func' => 'sessions', 'url' => 'sys_user/sessions', 'label' => 'menu.sessions', 'icon' => 'bi-hdd-network',   'actions' => ['view', 'delete']],
            ['func' => 'settings', 'url' => 'sys_user/settings', 'label' => 'menu.settings', 'icon' => 'bi-sliders',      'actions' => ['view', 'edit']],
        ],
    ],
    'sys_acl' => [
        'icon' => 'bi-shield-lock', 'label' => 'module.sys_acl',
        'items' => [
            ['func' => 'roles',       'url' => 'sys_acl/roles',       'label' => 'menu.roles',       'icon' => 'bi-person-gear',   'actions' => $crud],
            ['func' => 'permissions', 'url' => 'sys_acl/permissions', 'label' => 'menu.permissions', 'icon' => 'bi-key',           'actions' => $crud],
            ['func' => 'userroles',   'url' => 'sys_acl/userroles',   'label' => 'menu.userroles',   'icon' => 'bi-person-check',  'actions' => $crud],
        ],
    ],
    'sys_security' => [
        'icon' => 'bi-shield-lock', 'label' => 'module.sys_security',
        'items' => [
            ['func' => 'policy',     'url' => 'sys_security/policy',     'label' => 'menu.sec_policy',     'icon' => 'bi-shield-check', 'actions' => ['view', 'edit']],
            ['func' => 'iprules',    'url' => 'sys_security/iprules',    'label' => 'menu.sec_iprules',    'icon' => 'bi-globe2', 'actions' => $crud],
            ['func' => 'events',     'url' => 'sys_security/events',     'label' => 'menu.sec_events',     'icon' => 'bi-exclamation-triangle', 'actions' => ['view', 'edit']],
            ['func' => 'sessions',   'url' => 'sys_security/sessions',   'label' => 'menu.sec_sessions',   'icon' => 'bi-person-lock', 'actions' => ['view', 'edit']],
            ['func' => 'encryption', 'url' => 'sys_security/encryption', 'label' => 'menu.sec_encryption', 'icon' => 'bi-file-lock2', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_workflow' => [
        'icon' => 'bi-diagram-2', 'label' => 'module.sys_workflow',
        'items' => [
            ['func' => 'workflows', 'url' => 'sys_workflow/workflows', 'label' => 'menu.workflows', 'icon' => 'bi-bezier2',        'actions' => $crud],
            ['func' => 'instances', 'url' => 'sys_workflow/instances', 'label' => 'menu.instances', 'icon' => 'bi-play-circle',   'actions' => ['view', 'add', 'delete']],
            ['func' => 'tasks',     'url' => 'sys_workflow/tasks',     'label' => 'menu.tasks',     'icon' => 'bi-list-check',    'actions' => ['view', 'edit']],
        ],
    ],
    'sys_approval' => [
        'icon' => 'bi-patch-check', 'label' => 'module.sys_approval',
        'items' => [
            ['func' => 'policies', 'url' => 'sys_approval/policies', 'label' => 'menu.policies', 'icon' => 'bi-sliders2',     'actions' => $crud],
            ['func' => 'requests', 'url' => 'sys_approval/requests', 'label' => 'menu.requests', 'icon' => 'bi-envelope-check', 'actions' => ['view', 'add', 'edit', 'delete', 'approve']],
        ],
    ],
    'sys_sequence' => [
        'icon' => 'bi-123', 'label' => 'module.sys_sequence',
        'items' => [
            ['func' => 'rules',  'url' => 'sys_sequence/rules',  'label' => 'menu.numbering_rules', 'icon' => 'bi-sort-numeric-down', 'actions' => $crud],
            ['func' => 'issued', 'url' => 'sys_sequence/issued', 'label' => 'menu.numbering_issued', 'icon' => 'bi-journal-check',     'actions' => ['view', 'add']],
        ],
    ],
    'sys_masterdata' => [
        'icon' => 'bi-collection', 'label' => 'module.sys_masterdata',
        'items' => [
            ['func' => 'catalogs',  'url' => 'sys_masterdata/catalogs',  'label' => 'menu.sys_masterdata_catalogs',  'icon' => 'bi-journals', 'actions' => $crud],
            ['func' => 'items',     'url' => 'sys_masterdata/items',     'label' => 'menu.sys_masterdata_items',     'icon' => 'bi-list-ul', 'actions' => $crud],
            ['func' => 'relations', 'url' => 'sys_masterdata/relations', 'label' => 'menu.sys_masterdata_relations', 'icon' => 'bi-link-45deg', 'actions' => $crud],
            ['func' => 'quality',   'url' => 'sys_masterdata/quality',   'label' => 'menu.sys_masterdata_quality',   'icon' => 'bi-check2-square', 'actions' => ['view', 'edit']],
            ['func' => 'history',   'url' => 'sys_masterdata/history',   'label' => 'menu.sys_masterdata_history',   'icon' => 'bi-clock-history', 'actions' => ['view']],
        ],
    ],
    'sys_lang' => [
        'icon' => 'bi-translate', 'label' => 'module.sys_lang',
        'items' => [
            ['func' => 'languages',    'url' => 'sys_lang/languages',    'label' => 'menu.languages',    'icon' => 'bi-flag',     'actions' => $crud],
            ['func' => 'translations', 'url' => 'sys_lang/translations', 'label' => 'menu.translations', 'icon' => 'bi-fonts',    'actions' => $crud],
        ],
    ],
    'sys_email' => [
        'icon' => 'bi-envelope-at', 'label' => 'module.sys_email',
        'items' => [
            ['func' => 'accounts',  'url' => 'sys_email/accounts',  'label' => 'menu.mail_accounts',  'icon' => 'bi-hdd-network',   'actions' => $crud],
            ['func' => 'templates', 'url' => 'sys_email/templates', 'label' => 'menu.mail_templates', 'icon' => 'bi-file-earmark-code', 'actions' => $crud],
            ['func' => 'messages',  'url' => 'sys_email/messages',  'label' => 'menu.mail_messages',  'icon' => 'bi-inbox',         'actions' => ['view', 'edit']],
            ['func' => 'batches',   'url' => 'sys_email/batches',   'label' => 'menu.mail_batches',   'icon' => 'bi-envelope-paper', 'actions' => ['view', 'add', 'edit']],
            ['func' => 'settings',  'url' => 'sys_email/settings',  'label' => 'menu.mail_settings',  'icon' => 'bi-sliders',       'actions' => ['view', 'edit']],
        ],
    ],
    'sys_integration' => [
        'icon' => 'bi-plug', 'label' => 'module.sys_integration',
        'items' => [
            ['func' => 'connections', 'url' => 'sys_integration/connections', 'label' => 'menu.int_connections', 'icon' => 'bi-hdd-network', 'actions' => $crud],
            ['func' => 'jobs',        'url' => 'sys_integration/jobs',        'label' => 'menu.int_jobs',        'icon' => 'bi-arrow-left-right', 'actions' => $crud],
            ['func' => 'runs',        'url' => 'sys_integration/runs',        'label' => 'menu.int_runs',        'icon' => 'bi-clock-history', 'actions' => ['view', 'edit']],
            ['func' => 'inbox',       'url' => 'sys_integration/inbox',       'label' => 'menu.int_inbox',       'icon' => 'bi-inbox', 'actions' => ['view', 'edit']],
            ['func' => 'settings',    'url' => 'sys_integration/settings',    'label' => 'menu.int_settings',    'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_api' => [
        'icon' => 'bi-cloud-arrow-up', 'label' => 'module.sys_api',
        'items' => [
            ['func' => 'apis',     'url' => 'sys_api/apis',     'label' => 'menu.api_apis',     'icon' => 'bi-braces', 'actions' => $crud],
            ['func' => 'keys',     'url' => 'sys_api/keys',     'label' => 'menu.api_keys',     'icon' => 'bi-key', 'actions' => $crud],
            ['func' => 'logs',     'url' => 'sys_api/logs',     'label' => 'menu.api_logs',     'icon' => 'bi-activity', 'actions' => ['view']],
            ['func' => 'settings', 'url' => 'sys_api/settings', 'label' => 'menu.api_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_scheduler' => [
        'icon' => 'bi-alarm', 'label' => 'module.sys_scheduler',
        'items' => [
            ['func' => 'tasks',    'url' => 'sys_scheduler/tasks',    'label' => 'menu.sch_tasks',    'icon' => 'bi-list-task', 'actions' => $crud],
            ['func' => 'runs',     'url' => 'sys_scheduler/runs',     'label' => 'menu.sch_runs',     'icon' => 'bi-clock-history', 'actions' => ['view', 'edit']],
            ['func' => 'settings', 'url' => 'sys_scheduler/settings', 'label' => 'menu.sch_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_monitor' => [
        'icon' => 'bi-heart-pulse', 'label' => 'module.sys_monitor',
        'items' => [
            ['func' => 'dashboard',   'url' => 'sys_monitor/dashboard',   'label' => 'menu.mon_dashboard',   'icon' => 'bi-speedometer2', 'actions' => ['view']],
            ['func' => 'incidents',   'url' => 'sys_monitor/incidents',   'label' => 'menu.mon_incidents',   'icon' => 'bi-exclamation-octagon', 'actions' => ['view', 'edit', 'delete']],
            ['func' => 'performance', 'url' => 'sys_monitor/performance', 'label' => 'menu.mon_performance', 'icon' => 'bi-stopwatch', 'actions' => ['view']],
            ['func' => 'history',     'url' => 'sys_monitor/history',     'label' => 'menu.mon_history',     'icon' => 'bi-graph-up', 'actions' => ['view']],
            ['func' => 'checks',      'url' => 'sys_monitor/checks',      'label' => 'menu.mon_checks',      'icon' => 'bi-check2-circle', 'actions' => ['view', 'edit']],
            ['func' => 'settings',    'url' => 'sys_monitor/settings',    'label' => 'menu.mon_settings',    'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_log' => [
        'icon' => 'bi-journal-text', 'label' => 'module.sys_log',
        'items' => [
            ['func' => 'operations', 'url' => 'sys_log/operations', 'label' => 'menu.operations', 'icon' => 'bi-activity',       'actions' => ['view']],
            ['func' => 'datalogs',   'url' => 'sys_log/datalogs',   'label' => 'menu.datalogs',   'icon' => 'bi-clock-history', 'actions' => ['view']],
        ],
    ],
    'sys_cache' => [
        'icon' => 'bi-lightning-charge', 'label' => 'module.sys_cache',
        'items' => [
            ['func' => 'dashboard',  'url' => 'sys_cache/dashboard',  'label' => 'menu.cache_dashboard',  'icon' => 'bi-speedometer', 'actions' => ['view', 'delete']],
            ['func' => 'namespaces', 'url' => 'sys_cache/namespaces', 'label' => 'menu.cache_namespaces', 'icon' => 'bi-collection', 'actions' => $crud],
            ['func' => 'entries',    'url' => 'sys_cache/entries',    'label' => 'menu.cache_entries',    'icon' => 'bi-list-ul', 'actions' => ['view', 'delete']],
            ['func' => 'rules',      'url' => 'sys_cache/rules',      'label' => 'menu.cache_rules',      'icon' => 'bi-arrow-repeat', 'actions' => $crud],
            ['func' => 'logs',       'url' => 'sys_cache/logs',       'label' => 'menu.cache_logs',       'icon' => 'bi-journal-check', 'actions' => ['view']],
            ['func' => 'settings',   'url' => 'sys_cache/settings',   'label' => 'menu.cache_settings',   'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_backup' => [
        'icon' => 'bi-safe', 'label' => 'module.sys_backup',
        'items' => [
            ['func' => 'backups',   'url' => 'sys_backup/backups',   'label' => 'menu.backups',          'icon' => 'bi-archive',     'actions' => ['view', 'add', 'edit', 'delete']],
            ['func' => 'schedules', 'url' => 'sys_backup/schedules', 'label' => 'menu.backup_schedules', 'icon' => 'bi-alarm',       'actions' => $crud],
            ['func' => 'restores',  'url' => 'sys_backup/restores',  'label' => 'menu.restores',         'icon' => 'bi-clock-history', 'actions' => ['view', 'add']],
        ],
    ],
    'sys_maintenance' => [
        'icon' => 'bi-tools', 'label' => 'module.sys_maintenance',
        'items' => [
            ['func' => 'status',   'url' => 'sys_maintenance/status',   'label' => 'menu.mt_status',   'icon' => 'bi-heart-pulse', 'actions' => ['view', 'edit']],
            ['func' => 'windows',  'url' => 'sys_maintenance/windows',  'label' => 'menu.mt_windows',  'icon' => 'bi-calendar-event', 'actions' => $crud],
            ['func' => 'logs',     'url' => 'sys_maintenance/logs',     'label' => 'menu.mt_logs',     'icon' => 'bi-journal-text', 'actions' => ['view', 'add']],
            ['func' => 'settings', 'url' => 'sys_maintenance/settings', 'label' => 'menu.mt_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'sys_config' => [
        'icon' => 'bi-gear-wide-connected', 'label' => 'module.sys_config',
        'items' => [
            ['func' => 'values',  'url' => 'sys_config/values',  'label' => 'menu.sys_config_values',  'icon' => 'bi-toggles', 'actions' => ['view', 'edit']],
            ['func' => 'params',  'url' => 'sys_config/params',  'label' => 'menu.sys_config_params',  'icon' => 'bi-list-columns', 'actions' => $crud],
            ['func' => 'history', 'url' => 'sys_config/history', 'label' => 'menu.sys_config_history', 'icon' => 'bi-clock-history', 'actions' => ['view', 'edit']],
        ],
    ],
    'com_notification' => [
        'icon' => 'bi-bell', 'label' => 'module.com_notification',
        'items' => [
            ['func' => 'notifications', 'url' => 'com_notification/notifications', 'label' => 'menu.notifications', 'icon' => 'bi-megaphone', 'actions' => ['view', 'add', 'delete']],
        ],
    ],
    'com_file' => [
        'icon' => 'bi-folder2-open', 'label' => 'module.com_file',
        'items' => [
            ['func' => 'files', 'url' => 'com_file/files', 'label' => 'menu.files',      'icon' => 'bi-files',       'actions' => $crud],
            ['func' => 'types', 'url' => 'com_file/types', 'label' => 'menu.file_types', 'icon' => 'bi-file-earmark-check', 'actions' => $crud],
        ],
    ],
    'com_document' => [
        'icon' => 'bi-file-earmark-text', 'label' => 'module.com_document',
        'items' => [
            ['func' => 'documents',  'url' => 'com_document/documents',  'label' => 'menu.documents',      'icon' => 'bi-file-earmark-richtext', 'actions' => ['view', 'add', 'edit', 'delete', 'approve']],
            ['func' => 'categories', 'url' => 'com_document/categories', 'label' => 'menu.doc_categories', 'icon' => 'bi-tags',                      'actions' => $crud],
        ],
    ],
    'com_template' => [
        'icon' => 'bi-file-earmark-ruled', 'label' => 'module.com_template',
        'items' => [
            ['func' => 'templates', 'url' => 'com_template/templates', 'label' => 'menu.tpl_templates', 'icon' => 'bi-layout-text-window', 'actions' => ['view', 'add', 'edit', 'delete', 'approve']],
        ],
    ],
    'com_search' => [
        'icon' => 'bi-search', 'label' => 'module.com_search',
        'items' => [
            ['func' => 'search',   'url' => 'com_search/search',  'label' => 'menu.search_page',     'icon' => 'bi-search', 'actions' => ['view']],
            ['func' => 'saved',    'url' => 'com_search/saved',   'label' => 'menu.search_saved',    'icon' => 'bi-bookmark-star', 'actions' => ['view', 'add', 'delete']],
            ['func' => 'sources',  'url' => 'com_search/sources', 'label' => 'menu.search_sources',  'icon' => 'bi-database-gear', 'actions' => ['view', 'edit']],
            ['func' => 'logs',     'url' => 'com_search/logs',    'label' => 'menu.search_logs',     'icon' => 'bi-journal-check', 'actions' => ['view']],
            ['func' => 'settings', 'url' => 'com_search/settings', 'label' => 'menu.search_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'com_report' => [
        'icon' => 'bi-bar-chart-line', 'label' => 'module.com_report',
        'items' => [
            ['func' => 'reports',  'url' => 'com_report/reports',  'label' => 'menu.rpt_reports',  'icon' => 'bi-file-earmark-bar-graph', 'actions' => $crud],
            ['func' => 'history',  'url' => 'com_report/history',  'label' => 'menu.rpt_history',  'icon' => 'bi-clock-history', 'actions' => ['view', 'delete']],
            ['func' => 'settings', 'url' => 'com_report/settings', 'label' => 'menu.rpt_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'com_importexport' => [
        'icon' => 'bi-arrow-left-right', 'label' => 'module.com_importexport',
        'items' => [
            ['func' => 'imports', 'url' => 'com_importexport/imports', 'label' => 'menu.imports', 'icon' => 'bi-box-arrow-in-down', 'actions' => ['view', 'add', 'edit', 'delete']],
            ['func' => 'exports', 'url' => 'com_importexport/exports', 'label' => 'menu.exports', 'icon' => 'bi-box-arrow-up',      'actions' => ['view', 'add', 'delete']],
        ],
    ],
    'com_customfield' => [
        'icon' => 'bi-ui-checks-grid', 'label' => 'module.com_customfield',
        'items' => [
            ['func' => 'fields', 'url' => 'com_customfield/fields', 'label' => 'menu.cf_fields', 'icon' => 'bi-input-cursor', 'actions' => $crud],
            ['func' => 'values', 'url' => 'com_customfield/values', 'label' => 'menu.cf_values', 'icon' => 'bi-table', 'actions' => ['view', 'edit']],
        ],
    ],
    'com_ai' => [
        'icon' => 'bi-stars', 'label' => 'module.com_ai',
        'items' => [
            ['func' => 'chat',     'url' => 'com_ai/chat',     'label' => 'menu.ai_chat',     'icon' => 'bi-chat-dots', 'actions' => ['view', 'add', 'delete']],
            ['func' => 'analysis', 'url' => 'com_ai/analysis', 'label' => 'menu.ai_analysis', 'icon' => 'bi-graph-up-arrow', 'actions' => ['view']],
            ['func' => 'docs',     'url' => 'com_ai/docs',     'label' => 'menu.ai_docs',     'icon' => 'bi-file-earmark-text', 'actions' => $crud],
            ['func' => 'schemas',  'url' => 'com_ai/schemas',  'label' => 'menu.ai_schemas',  'icon' => 'bi-input-cursor-text', 'actions' => $crud],
            ['func' => 'models',   'url' => 'com_ai/models',   'label' => 'menu.ai_models',   'icon' => 'bi-cpu', 'actions' => $crud],
            ['func' => 'quotas',   'url' => 'com_ai/quotas',   'label' => 'menu.ai_quotas',   'icon' => 'bi-speedometer2', 'actions' => $crud],
            ['func' => 'usage',    'url' => 'com_ai/usage',    'label' => 'menu.ai_usage',    'icon' => 'bi-receipt', 'actions' => ['view']],
            ['func' => 'settings', 'url' => 'com_ai/settings', 'label' => 'menu.ai_settings', 'icon' => 'bi-sliders', 'actions' => ['view', 'edit']],
        ],
    ],
    'bsn001' => [
        'icon' => 'bi-box-seam', 'label' => 'module.bsn001',
        'items' => [
            ['func' => 'products', 'url' => 'bsn001/products', 'label' => 'menu.bsn_products', 'icon' => 'bi-box', 'actions' => ['view', 'add', 'edit', 'delete']],
            ['func' => 'nodecfg',  'url' => 'bsn001/nodecfg',  'label' => 'menu.bsn_nodecfg',  'icon' => 'bi-diagram-3', 'actions' => ['view', 'edit']],
        ],
    ],
];
