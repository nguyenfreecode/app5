<?php
declare(strict_types=1);

namespace App\Modules\Sys_integration\Controllers;

use App\Core\KvSettingsController;

class SettingsController extends KvSettingsController
{
    protected string $mod = 'sys_integration';
    protected string $titleKey = 'menu.int_settings';
    protected array $defs = [
        'enabled' => ['bool', 0, 1, '1', 'int.s.enabled', 'int.s.enabled_h'],
        'max_rows' => ['int', 10, 50000, '5000', 'int.s.max_rows', 'int.s.max_rows_h'],
        'history_days' => ['int', 1, 3650, '90', 'int.s.history_days'],
    ];
}
