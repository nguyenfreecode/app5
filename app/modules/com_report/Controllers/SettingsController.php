<?php
declare(strict_types=1);

namespace App\Modules\Com_report\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Report\Report;

class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const INTS = ['max_rows' => [100, 100000, 5000], 'export_max' => [100, 500000, 50000], 'history_days' => [1, 3650, 180]];

    public function indexAction()
    {
        $v = [];
        foreach (self::INTS as $k => $d) {
            $v[$k] = Report::setting($k, (string) $d[2]);
        }
        $v['record_history'] = Report::setting('record_history', '1');
        $this->render('com_report/settings/index', ['title' => t('menu.rpt_settings'), 'v' => $v, 'ints' => self::INTS, 'canEdit' => can('com_report.settings.edit')]);
    }

    public function saveAction()
    {
        Logger::operation('update', 'com_report settings');
        foreach (self::INTS as $k => [$lo, $hi, $d]) {
            Report::saveSetting($k, (string) max($lo, min($hi, (int) $this->request->getPost($k, 'int', $d))));
        }
        Report::saveSetting('record_history', $this->request->getPost('record_history') ? '1' : '0');
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_report/settings');
    }
}
