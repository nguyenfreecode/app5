<?php
declare(strict_types=1);

namespace App\Modules\Sys_scheduler\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Scheduler\Scheduler;

/** Tac vu tu dong: chon tac vu he thong, dat lich (dinh ky / hang ngay / tuan / thang / 1 lan / thu cong), thu lai khi loi. */
class TasksController extends CrudController
{
    protected string $table = 'sys_scheduler_tasks';
    protected string $permFunc = 'tasks';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.sch_tasks';
    protected array $searchCols = ['t.code', 't.name', 't.handler'];
    protected string $orderBy = 't.code';
    protected array $actionPerm = ['run' => 'edit'];

    protected function fields(): array
    {
        $h = [];
        foreach (Scheduler::handlers() as $k => $d) {
            $h[$k] = t($d[2]) . ' (' . $k . ')';
        }
        $wd = [];
        foreach ([1, 2, 3, 4, 5, 6, 0] as $d) {
            $wd[$d] = t('sch.wd.' . $d);
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true, 'readonly' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'handler', 'label' => 'sch.handler', 'type' => 'select', 'required' => true, 'options' => $h],
            ['name' => 'params', 'label' => 'sch.params', 'nullable' => true, 'help' => 'sch.params_hint'],
            ['name' => 'schedule_type', 'label' => 'sch.schedule', 'type' => 'select', 'required' => true, 'default' => 'interval', 'options' => array_combine(['manual', 'interval', 'daily', 'weekly', 'monthly', 'once'], array_map(fn($x) => t('sch.t.' . $x), ['manual', 'interval', 'daily', 'weekly', 'monthly', 'once']))],
            ['name' => 'interval_minutes', 'label' => 'sch.interval', 'type' => 'number', 'default' => 60, 'help' => 'sch.interval_hint'],
            ['name' => 'run_time', 'label' => 'sch.run_time', 'nullable' => true, 'help' => 'sch.run_time_hint'],
            ['name' => 'weekday', 'label' => 'sch.weekday', 'type' => 'select', 'options' => $wd],
            ['name' => 'monthday', 'label' => 'sch.monthday', 'type' => 'number', 'nullable' => true],
            ['name' => 'run_at', 'label' => 'sch.run_at', 'nullable' => true, 'help' => 'sch.run_at_hint'],
            ['name' => 'max_retries', 'label' => 'int.max_retries', 'type' => 'number', 'default' => 0],
            ['name' => 'retry_minutes', 'label' => 'int.retry_minutes', 'type' => 'number', 'default' => 5, 'help' => 'int.retry_hint'],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'checkbox'],
        ];
    }

    protected function showForm(?array $row, array $values, array $errors = []): void
    {
        if (!$row) {
            $values += ['enabled' => 1];
        }
        parent::showForm($row, $values, $errors);
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'sch.schedule', 'fn' => function (array $r) {
                $s = e(t('sch.t.' . $r['schedule_type']));
                return match ($r['schedule_type']) {
                    'interval' => $s . ' <small class="text-muted">' . (int) $r['interval_minutes'] . ' ' . e(t('int.min')) . '</small>',
                    'daily' => $s . ' <small class="text-muted">' . e((string) $r['run_time']) . '</small>',
                    'weekly' => $s . ' <small class="text-muted">' . e(t('sch.wd.' . (int) $r['weekday'])) . ' ' . e((string) $r['run_time']) . '</small>',
                    'monthly' => $s . ' <small class="text-muted">' . (int) $r['monthday'] . ' ' . e((string) $r['run_time']) . '</small>',
                    default => $s,
                };
            }],
            ['type' => 'html', 'label' => 'sch.next', 'fn' => fn(array $r) => $r['next_run_at'] ? e(fmt_datetime($r['next_run_at'])) : '—'],
            ['type' => 'html', 'label' => 'int.last_run', 'fn' => fn(array $r) => $r['last_run_at'] ? '<span class="badge text-bg-' . ['ok' => 'success', 'retry' => 'warning', 'failed' => 'danger'][$r['last_status']] . '">' . e(t('int.st.' . $r['last_status'])) . '</span> <small>' . e(fmt_datetime($r['last_run_at'])) . '</small>' : '—'],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'bool'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!$old && !preg_match('/^[A-Za-z0-9_.\-]{2,40}$/', (string) ($data['code'] ?? ''))) {
            return t('msg.invalid_value') . ' (code)';
        }
        if (!isset(Scheduler::handlers()[$data['handler']])) {
            return t('msg.invalid_value') . ' (handler)';
        }
        $type = $data['schedule_type'];
        $rt = (string) ($data['run_time'] ?? '');
        if (in_array($type, ['daily', 'weekly', 'monthly'], true) && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $rt)) {
            return t('sch.err.time');
        }
        $data['interval_minutes'] = max(1, min(525600, (int) $data['interval_minutes']));
        $data['weekday'] = $type === 'weekly' ? max(0, min(6, (int) ($data['weekday'] ?? 1))) : null;
        $data['monthday'] = $type === 'monthly' ? max(1, min(31, (int) ($data['monthday'] ?? 1))) : null;
        if ($type === 'once') {
            $ts = strtotime((string) ($data['run_at'] ?? ''));
            if (!$ts) {
                return t('sch.err.run_at');
            }
            $data['run_at'] = date('Y-m-d H:i:s', $ts);
        } else {
            $data['run_at'] = null;
        }
        if (!in_array($type, ['daily', 'weekly', 'monthly'], true)) {
            $data['run_time'] = null;
        }
        $data['max_retries'] = max(0, min(10, (int) $data['max_retries']));
        $data['retry_minutes'] = max(1, min(1440, (int) $data['retry_minutes']));
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        Scheduler::reschedule($id);
    }

    protected function rowActions(array $row): string
    {
        $h = '';
        if (can('sys_scheduler.tasks.edit')) {
            $h .= '<form method="post" action="' . e(url('sys_scheduler/tasks/run')) . '" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><button class="btn btn-sm btn-outline-success" title="' . e(t('int.run_now')) . '"><i class="bi bi-play-fill"></i></button></form> ';
        }
        if (can('sys_scheduler.runs.view')) {
            $h .= '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_scheduler/runs?task=' . (int) $row['id'])) . '" title="' . e(t('int.history')) . '"><i class="bi bi-clock-history"></i></a> ';
        }
        return $h;
    }

    public function runAction()
    {
        $t = $this->request->isPost() ? Repo::find('sys_scheduler_tasks', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$t) {
            return $this->notFound();
        }
        Logger::operation('update', 'sys_scheduler_tasks#' . $t['id'] . ' run');
        $rid = Scheduler::run($t, 'manual', 1, null, (int) di('auth')->id());
        $r = Repo::find('sys_scheduler_runs', $rid, true);
        $ok = $r['status'] === 'ok';
        $this->flash($ok ? 'success' : ($r['status'] === 'retry' ? 'warning' : 'danger'), $ok ? t('sch.run_ok') . ': ' . $r['output'] : t('int.run_fail', ['n' => 0]) . ': ' . $r['error']);
        return $this->redirect('sys_scheduler/tasks');
    }
}
