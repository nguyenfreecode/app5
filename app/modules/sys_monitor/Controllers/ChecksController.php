<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Monitor\Monitor;
use App\Core\Repo;

/** Danh muc kiem tra (co dinh) + chinh nguong canh bao / bat tat; chay kiem tra ngay. */
class ChecksController extends BaseController
{
    protected string $permFunc = 'checks';
    protected bool $globalWrite = true;
    protected array $postOnly = ['run'];
    protected array $actionPerm = ['save' => 'edit', 'run' => 'edit'];

    public function indexAction()
    {
        Monitor::seedChecks();
        $this->render('sys_monitor/checks/index', ['title' => t('menu.mon_checks'), 'rows' => Repo::all('SELECT * FROM sys_monitor_checks WHERE deleted_at IS NULL ORDER BY id'), 'canEdit' => can('sys_monitor.checks.edit')]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys_monitor_checks', (int) $id);
        if (!$r) {
            return $this->redirect('sys_monitor/checks');
        }
        $this->render('sys_monitor/checks/form', ['title' => t('mon.chk.' . $r['code']), 'r' => $r]);
    }

    public function saveAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_monitor_checks', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$r) {
            return $this->redirect('sys_monitor/checks');
        }
        $w = (float) str_replace(',', '.', (string) $this->post('warn_value', '0'));
        $c = (float) str_replace(',', '.', (string) $this->post('crit_value', '0'));
        if ($w < 0 || $c < $w) {
            $this->flash('danger', t('mon.err.thresholds'));
            return $this->redirect('sys_monitor/checks/edit/' . $r['id']);
        }
        Logger::operation('update', 'sys_monitor_checks#' . $r['id']);
        Repo::update('sys_monitor_checks', (int) $r['id'], ['warn_value' => $w, 'crit_value' => $c, 'enabled' => $this->request->getPost('enabled') ? 1 : 0, 'breach_count' => 0]);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_monitor/checks');
    }

    public function runAction()
    {
        Logger::operation('update', 'sys_monitor run checks');
        Monitor::evaluate();
        $this->flash('success', t('mon.checked_now'));
        return $this->redirect('sys_monitor/checks');
    }
}
