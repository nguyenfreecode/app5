<?php
declare(strict_types=1);

namespace App\Modules\Sys_api\Controllers;

use App\Core\KvSettingsController;

class SettingsController extends KvSettingsController
{
    protected string $mod = 'sys_api';
    protected string $titleKey = 'menu.api_settings';
    protected array $defs = [
        'enabled' => ['bool', 0, 1, '1', 'api.s.enabled', 'api.s.enabled_h'],
        'token_ttl' => ['int', 60, 86400, '3600', 'api.s.token_ttl'],
        'default_rate' => ['int', 0, 100000, '60', 'api.s.default_rate'],
        'default_quota' => ['int', 0, 100000000, '10000', 'api.s.default_quota'],
        'log_days' => ['int', 1, 3650, '90', 'api.s.log_days'],
    ];
}
