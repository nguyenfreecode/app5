<?php
declare(strict_types=1);

namespace App\Modules\Sys_maintenance\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Maint\Maint;
use App\Core\Repo;

/** Lich su bao tri, nang cap, don dep, kiem tra; ghi them thu cong. */
class LogsController extends BaseController
{
    protected string $permFunc = 'logs';
    protected array $actionPerm = ['add' => 'add'];

    public function indexAction()
    {
        $type = (string) $this->request->getQuery('type', 'string', '');
        $where = ['1=1'];
        $b = [];
        if (in_array($type, ['maintenance', 'upgrade', 'cleanup', 'check'], true)) {
            $where[] = 'l.log_type = ?';
            $b[] = $type;
        }
        $pg = Repo::page('l.*, u.username', 'sys_maintenance_logs l LEFT JOIN sys_user_users u ON u.id = l.user_id', $where, $b, 'l.id DESC', $this->page());
        $this->render('sys_maintenance/logs/index', ['title' => t('menu.mt_logs'), 'pg' => $pg, 'type' => $type, 'canAdd' => can('sys_maintenance.logs.add')]);
    }

    public function addAction()
    {
        if ($this->request->isPost()) {
            $title = mb_substr(trim((string) $this->post('title', '')), 0, 150);
            $type = (string) $this->request->getPost('log_type', 'string', 'maintenance');
            $res = (string) $this->request->getPost('result', 'string', 'ok');
            if ($title !== '' && in_array($type, ['maintenance', 'upgrade'], true) && in_array($res, ['ok', 'warning', 'error'], true)) {
                Logger::operation('create', 'sys_maintenance_logs ' . $title);
                Maint::log(null, $type, $title, $res, mb_substr((string) $this->post('details', ''), 0, 1000) ?: null, mb_substr(trim((string) $this->post('version', '')), 0, 30) ?: null);
                $this->flash('success', t('msg.saved'));
            }
        }
        return $this->redirect('sys_maintenance/logs');
    }
}
