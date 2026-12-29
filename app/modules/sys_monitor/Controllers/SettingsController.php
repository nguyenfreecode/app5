<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Mail\Mail;
use App\Core\Monitor\Monitor;

class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const INTS = ['sample_minutes' => [1, 60, 1], 'retention_days' => [1, 365, 14], 'slow_ms' => [100, 60000, 1500], 'refresh_sec' => [2, 60, 5], 'confirm_samples' => [1, 10, 2]];
    private const BOOLS = ['enabled' => 1, 'perf_enabled' => 1, 'notify_resolved' => 0];

    public function indexAction()
    {
        $v = [];
        foreach (self::INTS as $k => $d) {
            $v[$k] = Monitor::setting($k, (string) $d[2]);
        }
        foreach (self::BOOLS as $k => $d) {
            $v[$k] = Monitor::setting($k, (string) $d);
        }
        $v['alert_emails'] = Monitor::setting('alert_emails', '');
        $this->render('sys_monitor/settings/index', ['title' => t('menu.mon_settings'), 'v' => $v, 'ints' => self::INTS, 'bools' => array_keys(self::BOOLS), 'canEdit' => can('sys_monitor.settings.edit')]);
    }

    public function saveAction()
    {
        Logger::operation('update', 'sys_monitor settings');
        foreach (self::INTS as $k => [$lo, $hi, $d]) {
            Monitor::saveSetting($k, (string) max($lo, min($hi, (int) $this->request->getPost($k, 'int', $d))));
        }
        foreach (self::BOOLS as $k => $_) {
            Monitor::saveSetting($k, $this->request->getPost($k) ? '1' : '0');
        }
        Monitor::saveSetting('alert_emails', implode(', ', Mail::emails((string) $this->request->getPost('alert_emails', null, ''))));
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_monitor/settings');
    }
}
