<?php
declare(strict_types=1);

namespace App\Modules\Sys_integration\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Du lieu keo ve tu he thong ngoai (bang trung gian): xem, danh dau da xu ly/bo qua. */
class InboxController extends BaseController
{
    protected string $permFunc = 'inbox';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['mark' => 'edit'];

    public function indexAction()
    {
        $st = (string) $this->request->getQuery('status', 'string', 'new');
        $job = (int) $this->request->getQuery('job', 'int', 0);
        $where = ['1=1'];
        $b = [];
        if (in_array($st, ['new', 'processed', 'ignored'], true)) {
            $where[] = 'i.status = ?';
            $b[] = $st;
        }
        if ($job) {
            $where[] = 'i.job_id = ?';
            $b[] = $job;
        }
        $pg = Repo::page('i.*, j.name AS job_name', 'sys_integration_inbox i JOIN sys_integration_jobs j ON j.id = i.job_id', $where, $b, 'i.id DESC', $this->page());
        $this->render('sys_integration/inbox/index', ['title' => t('menu.int_inbox'), 'pg' => $pg, 'st' => $st, 'job' => $job, 'jobs' => Repo::all("SELECT id, name FROM sys_integration_jobs WHERE direction = 'pull' AND deleted_at IS NULL ORDER BY name"), 'canEdit' => can('sys_integration.inbox.edit')]);
    }

    public function markAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        $st = (string) $this->request->getPost('status', 'string', '');
        if ($this->request->isPost() && $id && in_array($st, ['processed', 'ignored', 'new'], true)) {
            Logger::operation('update', 'sys_integration_inbox#' . $id . ' ' . $st);
            Repo::exec('UPDATE sys_integration_inbox SET status = ?, updated_at = ? WHERE id = ?', [$st, date('Y-m-d H:i:s'), $id]);
        }
        return $this->redirect('sys_integration/inbox');
    }
}
