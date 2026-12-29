<?php
declare(strict_types=1);

namespace App\Modules\Sys_integration\Controllers;

use App\Core\CrudController;
use App\Core\Integration\Integ;
use App\Core\Logger;
use App\Core\Report\Report;
use App\Core\Repo;

/** Cong viec dong bo: day (push) bo du lieu cua nguon bao cao sang he thong ngoai, hoac keo (pull) du lieu ve bang trung gian. */
class JobsController extends CrudController
{
    protected string $table = 'sys_integration_jobs';
    protected string $permFunc = 'jobs';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.int_jobs';
    protected array $searchCols = ['t.code', 't.name', 't.path'];
    protected string $orderBy = 't.code';
    protected array $actionPerm = ['run' => 'edit'];

    protected function selectSql(): string
    {
        return 't.*, c.name AS conn_name';
    }

    protected function fromSql(): string
    {
        return 'sys_integration_jobs t JOIN sys_integration_connections c ON c.id = t.connection_id';
    }

    private function dsOptions(): array
    {
        $o = [];
        foreach (Report::datasets() as $k => $d) {
            $o[$k] = t($d['label']);
        }
        return $o;
    }

    protected function fields(): array
    {
        $conns = array_column(Repo::all('SELECT id, name FROM sys_integration_connections WHERE deleted_at IS NULL ORDER BY name'), 'name', 'id');
        $users = array_column(array_filter(Repo::all("SELECT id, username FROM sys_user_users WHERE deleted_at IS NULL AND status = 'active' ORDER BY username"),
            fn(array $u) => di('acl')->canManageUser((int) $u['id'])), 'username', 'id');
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true, 'readonly' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'connection_id', 'label' => 'int.connection', 'type' => 'select', 'required' => true, 'options' => $conns],
            ['name' => 'direction', 'label' => 'int.direction', 'type' => 'select', 'required' => true, 'default' => 'push', 'options' => ['push' => t('int.dir.push'), 'pull' => t('int.dir.pull')]],
            ['name' => 'dataset', 'label' => 'rpt.dataset', 'type' => 'select', 'options' => $this->dsOptions(), 'help' => 'int.dataset_hint'],
            ['name' => 'run_as', 'label' => 'int.run_as', 'type' => 'select', 'options' => $users, 'help' => 'int.run_as_hint'],
            ['name' => 'http_method', 'label' => 'int.http_method', 'type' => 'select', 'required' => true, 'default' => 'POST', 'options' => ['POST' => 'POST', 'PUT' => 'PUT', 'GET' => 'GET (pull)']],
            ['name' => 'path', 'label' => 'int.path', 'nullable' => true, 'help' => 'int.path_hint'],
            ['name' => 'batch_size', 'label' => 'int.batch_size', 'type' => 'number', 'default' => 100],
            ['name' => 'mapping', 'label' => 'int.mapping', 'type' => 'textarea', 'nullable' => true, 'help' => 'int.mapping_hint'],
            ['name' => 'id_field', 'label' => 'int.id_field', 'nullable' => true, 'help' => 'int.id_field_hint'],
            ['name' => 'interval_minutes', 'label' => 'int.interval', 'type' => 'number', 'default' => 0, 'help' => 'int.interval_hint'],
            ['name' => 'max_retries', 'label' => 'int.max_retries', 'type' => 'number', 'default' => 3],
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
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'], ['name' => 'conn_name', 'label' => 'int.connection'],
            ['type' => 'html', 'label' => 'int.direction', 'fn' => fn(array $r) => '<i class="bi bi-arrow-' . ($r['direction'] === 'push' ? 'up-right' : 'down-left') . '"></i> ' . e(t('int.dir.' . $r['direction'])) . ($r['dataset'] ? ' <span class="text-muted small">' . e($r['dataset']) . '</span>' : '')],
            ['type' => 'html', 'label' => 'int.interval', 'fn' => fn(array $r) => (int) $r['interval_minutes'] ? e($r['interval_minutes'] . ' ' . t('int.min')) : '<span class="text-muted">' . e(t('int.manual')) . '</span>'],
            ['type' => 'html', 'label' => 'int.last_run', 'fn' => fn(array $r) => $r['last_run_at'] ? '<span class="badge text-bg-' . ['ok' => 'success', 'retry' => 'warning', 'failed' => 'danger'][$r['last_status']] . '">' . e(t('int.st.' . $r['last_status'])) . '</span> <small>' . e(fmt_datetime($r['last_run_at'])) . '</small>' : '—'],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'bool'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!$old && !preg_match('/^[A-Za-z0-9_.\-]{2,40}$/', (string) ($data['code'] ?? ''))) {
            return t('msg.invalid_value') . ' (code)';
        }
        $path = (string) ($data['path'] ?? '');
        if ($path !== '' && !preg_match('#^[A-Za-z0-9/_.\-?=&%:~]{1,300}$#', $path)) {
            return t('msg.invalid_value') . ' (path)';
        }
        if ($data['direction'] === 'push') {
            if (empty($data['dataset']) || empty($data['run_as']) || $data['http_method'] === 'GET') {
                return t('int.err.job_cfg');
            }
        } else {
            $data['http_method'] = 'GET';
            $data['dataset'] = null;
            $data['run_as'] = null;
        }
        $data['batch_size'] = max(1, min(1000, (int) $data['batch_size']));
        $data['interval_minutes'] = max(0, min(525600, (int) $data['interval_minutes']));
        $data['max_retries'] = max(0, min(10, (int) $data['max_retries']));
        $data['retry_minutes'] = max(1, min(1440, (int) $data['retry_minutes']));
        $data['next_run_at'] = $data['interval_minutes'] > 0 && !empty($data['enabled']) ? date('Y-m-d H:i:s', time() + $data['interval_minutes'] * 60) : null;
        if (!empty($data['mapping'])) {
            $bad = array_filter(preg_split('/\R/', trim((string) $data['mapping'])), fn($l) => trim($l) !== '' && !preg_match('/^\s*[a-z][a-z0-9_]*\s*[:=]\s*[A-Za-z0-9_.-]{1,60}\s*$/', $l));
            if ($bad) {
                return t('int.err.mapping');
            }
        }
        return null;
    }

    protected function rowActions(array $row): string
    {
        $h = '';
        if (can('sys_integration.jobs.edit')) {
            $h .= '<form method="post" action="' . e(url('sys_integration/jobs/run')) . '" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><button class="btn btn-sm btn-outline-success" title="' . e(t('int.run_now')) . '"><i class="bi bi-play-fill"></i></button></form> ';
        }
        if (can('sys_integration.runs.view')) {
            $h .= '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_integration/runs?job=' . (int) $row['id'])) . '" title="' . e(t('int.history')) . '"><i class="bi bi-clock-history"></i></a> ';
        }
        return $h;
    }

    public function runAction()
    {
        $job = $this->request->isPost() ? Repo::find('sys_integration_jobs', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$job) {
            return $this->notFound();
        }
        Logger::operation('update', 'sys_integration_jobs#' . $job['id'] . ' run');
        $rid = Integ::run($job, 'manual', 1, null, (int) di('auth')->id());
        $r = Repo::find('sys_integration_runs', $rid, true);
        $ok = $r && $r['status'] === 'ok';
        $this->flash($ok ? 'success' : ($r['status'] === 'retry' ? 'warning' : 'danger'), t($ok ? 'int.run_ok' : 'int.run_fail', ['n' => (int) $r['records']]) . ($r['error'] ? ': ' . $r['error'] : ''));
        return $this->redirect('sys_integration/jobs');
    }
}
