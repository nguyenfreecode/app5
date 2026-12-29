<?php
declare(strict_types=1);

namespace App\Modules\Sys_scheduler\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Scheduler\Scheduler;

/** Lich su thuc thi, trang thai, ket qua va loi cua cac tac vu. */
class RunsController extends BaseController
{
    protected string $permFunc = 'runs';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['retry' => 'edit'];

    public function indexAction()
    {
        $st = (string) $this->request->getQuery('status', 'string', '');
        $task = (int) $this->request->getQuery('task', 'int', 0);
        $where = ['1=1'];
        $b = [];
        if (in_array($st, ['running', 'ok', 'error', 'retry', 'failed'], true)) {
            $where[] = 'r.status = ?';
            $b[] = $st;
        }
        if ($task) {
            $where[] = 'r.task_id = ?';
            $b[] = $task;
        }
        $pg = Repo::page('r.*, t.name AS task_name, t.code AS task_code', 'sys_scheduler_runs r JOIN sys_scheduler_tasks t ON t.id = r.task_id', $where, $b, 'r.id DESC', $this->page());
        $sum = Repo::all('SELECT status, COUNT(*) n FROM sys_scheduler_runs WHERE started_at > ? GROUP BY status', [date('Y-m-d H:i:s', time() - 86400)]);
        $this->render('sys_scheduler/runs/index', ['title' => t('menu.sch_runs'), 'pg' => $pg, 'st' => $st, 'task' => $task, 'tasks' => Repo::all('SELECT id, name FROM sys_scheduler_tasks WHERE deleted_at IS NULL ORDER BY name'), 'sum' => array_column($sum, 'n', 'status'), 'canRetry' => can('sys_scheduler.runs.edit')]);
    }

    public function retryAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_scheduler_runs', (int) $this->request->getPost('id', 'int', 0), true) : null;
        $t = $r ? Repo::find('sys_scheduler_tasks', (int) $r['task_id']) : null;
        if ($t && in_array($r['status'], ['failed', 'error', 'retry'], true)) {
            Logger::operation('update', 'sys_scheduler_runs#' . $r['id'] . ' retry');
            if ($r['status'] === 'retry') {
                Repo::exec("UPDATE sys_scheduler_runs SET status = 'error' WHERE id = ? AND status = 'retry'", [$r['id']]);
            }
            Scheduler::run($t, 'manual', 1, (int) ($r['parent_id'] ?: $r['id']), (int) di('auth')->id());
            $this->flash('success', t('int.retried'));
        }
        return $this->redirect('sys_scheduler/runs');
    }
}
