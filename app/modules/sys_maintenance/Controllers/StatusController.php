<?php
declare(strict_types=1);

namespace App\Modules\Sys_maintenance\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Maint\Maint;
use App\Core\Repo;

/** Trang thai he thong sau bao tri + kiem tra va don dep du lieu tam. */
class StatusController extends BaseController
{
    protected string $permFunc = 'status';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['cleanup' => 'edit', 'check' => 'edit'];

    public function indexAction()
    {
        $blocking = Maint::blocking();
        $this->render('sys_maintenance/status/index', ['title' => t('menu.mt_status'), 'plan' => Maint::plan(), 'blocking' => $blocking, 'banner' => Maint::banner(),
            'last' => Repo::all("SELECT log_type, title, result, details, created_at FROM sys_maintenance_logs WHERE log_type IN ('check','cleanup') ORDER BY id DESC LIMIT 5"),
            'db' => (string) Repo::val('SELECT VERSION()'), 'php' => PHP_VERSION, 'canEdit' => can('sys_maintenance.status.edit')]);
    }

    public function cleanupAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('update', 'sys_maintenance cleanup');
            $this->flash('success', t('mt.cleanup_done') . ': ' . Maint::cleanup(true));
        }
        return $this->redirect('sys_maintenance/status');
    }

    public function checkAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('update', 'sys_maintenance post-check');
            [$res, $sum] = Maint::postCheck();
            Maint::log(null, 'check', t('mt.check_title'), $res, $sum);
            $this->flash($res === 'ok' ? 'success' : ($res === 'warning' ? 'warning' : 'danger'), t('mt.check_title') . ': ' . $sum);
        }
        return $this->redirect('sys_maintenance/status');
    }
}
