<?php
declare(strict_types=1);

namespace App\Modules\Sys020\Controllers;

use App\Core\BaseController;
use App\Core\Integration\Integ;
use App\Core\Logger;
use App\Core\Repo;

/** Lich su va trang thai tich hop; thu lai thu cong cho cac lan that bai. */
class RunsController extends BaseController
{
    protected string $permFunc = 'runs';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['retry' => 'edit'];

    public function indexAction()
    {
        $st = (string) $this->request->getQuery('status', 'string', '');
        $job = (int) $this->request->getQuery('job', 'int', 0);
        $where = ['1=1'];
        $b = [];
        if (in_array($st, ['running', 'ok', 'error', 'retry', 'failed'], true)) {
            $where[] = 'r.status = ?';
            $b[] = $st;
        }
        if ($job) {
            $where[] = 'r.job_id = ?';
            $b[] = $job;
        }
        $pg = Repo::page('r.*, j.name AS job_name, j.code AS job_code, j.direction', 'sys020runs r JOIN sys020jobs j ON j.id = r.job_id', $where, $b, 'r.id DESC', $this->page());
        $sum = Repo::all("SELECT status, COUNT(*) n FROM sys020runs WHERE started_at > ? GROUP BY status", [date('Y-m-d H:i:s', time() - 86400)]);
        $this->render('sys020/runs/index', ['title' => t('menu.int_runs'), 'pg' => $pg, 'st' => $st, 'job' => $job, 'jobs' => Repo::all('SELECT id, name FROM sys020jobs WHERE deleted_at IS NULL ORDER BY name'), 'sum' => array_column($sum, 'n', 'status'), 'canRetry' => can('sys020.runs.edit')]);
    }

    public function retryAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys020runs', (int) $this->request->getPost('id', 'int', 0), true) : null;
        $job = $r ? Repo::find('sys020jobs', (int) $r['job_id']) : null;
        if ($job && in_array($r['status'], ['failed', 'error', 'retry'], true)) {
            Logger::operation('update', 'sys020runs#' . $r['id'] . ' retry');
            if ($r['status'] === 'retry') {
                Repo::exec("UPDATE sys020runs SET status = 'error' WHERE id = ? AND status = 'retry'", [$r['id']]);
            }
            Integ::run($job, 'manual', 1, (int) ($r['parent_id'] ?: $r['id']), (int) di('auth')->id());
            $this->flash('success', t('int.retried'));
        }
        return $this->redirect('sys020/runs');
    }
}
