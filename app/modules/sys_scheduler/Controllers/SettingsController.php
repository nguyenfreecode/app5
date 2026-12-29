<?php
declare(strict_types=1);

namespace App\Modules\Sys_scheduler\Controllers;

use App\Core\KvSettingsController;

class SettingsController extends KvSettingsController
{
    protected string $mod = 'sys_scheduler';
    protected string $titleKey = 'menu.sch_settings';
    protected array $defs = [
        'enabled' => ['bool', 0, 1, '1', 'sch.s.enabled', 'sch.s.enabled_h'],
        'history_days' => ['int', 1, 3650, '90', 'sch.s.history_days'],
    ];
}
