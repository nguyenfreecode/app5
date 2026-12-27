<?php
declare(strict_types=1);

namespace App\Modules\Sys015\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Monitor\Monitor;
use App\Core\Repo;

/** Danh muc kiem tra (co dinh) + chinh nguong canh bao / bat tat; chay kiem tra ngay. */
class ChecksController extends BaseController
{
    protected string $permFunc = 'checks';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit', 'run' => 'edit'];

    public function indexAction()
    {
        Monitor::seedChecks();
        $this->render('sys015/checks/index', ['title' => t('menu.mon_checks'), 'rows' => Repo::all('SELECT * FROM sys015checks WHERE deleted_at IS NULL ORDER BY id'), 'canEdit' => can('sys015.checks.edit')]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys015checks', (int) $id);
        if (!$r) {
            return $this->redirect('sys015/checks');
        }
        $this->render('sys015/checks/form', ['title' => t('mon.chk.' . $r['code']), 'r' => $r]);
    }

    public function saveAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys015checks', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$r) {
            return $this->redirect('sys015/checks');
        }
        $w = (float) str_replace(',', '.', (string) $this->post('warn_value', '0'));
        $c = (float) str_replace(',', '.', (string) $this->post('crit_value', '0'));
        if ($w < 0 || $c < $w) {
            $this->flash('danger', t('mon.err.thresholds'));
            return $this->redirect('sys015/checks/edit/' . $r['id']);
        }
        Logger::operation('update', 'sys015checks#' . $r['id']);
        Repo::update('sys015checks', (int) $r['id'], ['warn_value' => $w, 'crit_value' => $c, 'enabled' => $this->request->getPost('enabled') ? 1 : 0, 'breach_count' => 0]);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys015/checks');
    }

    public function runAction()
    {
        Logger::operation('update', 'sys015 run checks');
        Monitor::evaluate();
        $this->flash('success', t('mon.checked_now'));
        return $this->redirect('sys015/checks');
    }
}
