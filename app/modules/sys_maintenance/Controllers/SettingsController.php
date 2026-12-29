<?php
declare(strict_types=1);

namespace App\Modules\Sys_maintenance\Controllers;

use App\Core\KvSettingsController;
use App\Core\Maint\Maint;

class SettingsController extends KvSettingsController
{
    protected string $mod = 'sys_maintenance';
    protected string $titleKey = 'menu.mt_settings';
    protected array $defs = [
        'notice_hours' => ['int', 1, 720, '24', 'mt.s.notice_hours', 'mt.s.notice_hours_h'],
        'tmp_days' => ['int', 0, 365, '2', 'mt.s.tmp_days'],
        'sessions_days' => ['int', 1, 3650, '30', 'mt.s.sessions_days'],
        'log_days' => ['int', 1, 3650, '365', 'mt.s.log_days'],
        'auto_cleanup' => ['bool', 0, 1, '1', 'mt.s.auto_cleanup', 'mt.s.auto_cleanup_h'],
        'post_check' => ['bool', 0, 1, '1', 'mt.s.post_check'],
    ];

    protected function afterSave(): void
    {
        Maint::forget();
    }
}
