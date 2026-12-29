<?php
declare(strict_types=1);

namespace App\Modules\Sys_workflow\Controllers;

use App\Core\Approvers;
use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Workflow;

/** Thiet ke quy trinh: buoc (steps), chuyen tiep/dieu kien (transitions), kiem tra, kich hoat, sao chep thanh phien ban moi. */
class WorkflowsController extends CrudController
{
    protected string $table = 'sys_workflow_workflows';
    protected string $permFunc = 'workflows';
    protected string $titleKey = 'menu.workflows';
    protected array $searchCols = ['t.code', 't.name', 't.doc_type'];
    protected string $orderBy = 't.id DESC';
    protected array $actionPerm = [
        'design' => 'view', 'activate' => 'edit', 'deactivate' => 'edit', 'copy' => 'add',
        'save-step' => 'edit', 'delete-step' => 'edit', 'save-transition' => 'edit', 'delete-transition' => 'edit',
    ];
    private const STEP_TYPES = ['start', 'task', 'approval', 'condition', 'parallel_split', 'parallel_join', 'end'];
    private const OPS = ['=', '!=', '>', '>=', '<', '<=', 'in', 'contains'];

    protected function scopeWhere(): array
    {
        return di('acl')->scopeSql($this->permCode($this->dispatcher->getActionName()), 't.node_id');
    }

    protected function selectSql(): string
    {
        return 't.*, n.code AS node_code, (SELECT COUNT(*) FROM sys_workflow_instances i WHERE i.workflow_id = t.id AND i.status = \'running\') AS running_count';
    }

    protected function fromSql(): string
    {
        return '`sys_workflow_workflows` t LEFT JOIN sys_org_nodes n ON n.id = t.node_id';
    }

    private function nodeOptions(string $perm): array
    {
        [$sw, $sb] = di('acl')->scopeSql($perm, 'n.id');
        $o = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb) as $n) {
            $o[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return $o;
    }

    protected function fields(): array
    {
        $editing = $this->request->getPost('id') || ($this->dispatcher->getParams()[0] ?? null);
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'doc_type', 'label' => 'field.doc_type', 'required' => true, 'help' => 'help.doc_type'],
            ['name' => 'node_id', 'label' => 'field.scope_node', 'type' => 'select', 'options' => $this->nodeOptions('sys_workflow.workflows.' . ($editing ? 'edit' : 'add')), 'help' => 'help.wf_scope'],
            ['name' => 'description', 'label' => 'field.description', 'type' => 'textarea', 'nullable' => true],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'doc_type', 'label' => 'field.doc_type'],
            ['type' => 'html', 'label' => 'field.scope_node', 'fn' => fn(array $r) => $r['node_code'] ? e($r['node_code']) : '<span class="badge text-bg-light">' . e(t('common.all_system')) . '</span>'],
            ['name' => 'version', 'label' => 'field.version'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
            ['type' => 'html', 'label' => 'field.running', 'fn' => fn(array $r) => (int) $r['running_count']],
        ];
    }

    protected function rowActions(array $r): string
    {
        $h = '<a class="btn btn-sm btn-outline-info" href="' . e(url('sys_workflow/workflows/design/' . $r['id'])) . '" title="' . e(t('wf.design')) . '"><i class="bi bi-bezier2"></i></a> ';
        if (can('sys_workflow.workflows.add')) {
            $h .= $this->miniPost('copy', (int) $r['id'], 'bi-copy', 'outline-secondary', t('wf.copy'), t('msg.confirm_copy_wf'));
        }
        if (can('sys_workflow.workflows.edit')) {
            $h .= $r['status'] === 'active'
                ? $this->miniPost('deactivate', (int) $r['id'], 'bi-pause-circle', 'outline-warning', t('wf.deactivate'))
                : $this->miniPost('activate', (int) $r['id'], 'bi-play-circle', 'outline-success', t('wf.activate'));
        }
        return $h;
    }

    private function miniPost(string $action, int $id, string $icon, string $cls, string $title, ?string $confirm = null): string
    {
        return '<form method="post" action="' . e(url('sys_workflow/workflows/' . $action)) . '" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field()
            . '<input type="hidden" name="id" value="' . $id . '"><button class="btn btn-sm btn-' . $cls . '" title="' . e($title) . '"><i class="bi ' . $icon . '"></i></button></form> ';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $acl = di('acl');
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', (string) ($data['code'] ?? ''))) {
            return t('msg.invalid_value') . ' (code)';
        }
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,60}$/', (string) ($data['doc_type'] ?? ''))) {
            return t('msg.invalid_value') . ' (doc_type)';
        }
        $perm = 'sys_workflow.workflows.' . ($old ? 'edit' : 'add');
        $nid = !empty($data['node_id']) ? (int) $data['node_id'] : null;
        if ($nid === null ? $acl->scope($perm) !== null : !$acl->canNode($perm, $nid)) {
            return t('msg.forbidden');
        }
        if ($old && $old['status'] === 'active' && $old['doc_type'] !== $data['doc_type']) {
            return t('wf.err.locked_active');
        }
        if (!$old) {
            $data['status'] = 'draft';
            $data['version'] = 1;
        }
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        if ($row['status'] === 'active') {
            return t('wf.err.locked_active');
        }
        if (Repo::val("SELECT COUNT(*) FROM sys_workflow_instances WHERE workflow_id = ? AND status IN ('running','revision')", [$row['id']])) {
            return t('wf.err.has_running');
        }
        return null;
    }

    // ------------------------------------------------------------------ trang thiet ke
    private function loadWorkflow($id): ?array
    {
        $w = $this->findScoped((int) $id);
        return $w && $w['deleted_at'] === null ? $w : null;
    }

    /** Chi sua cau truc khi khong hoat dong va khong co instance dang chay. */
    private function editableReason(array $w): ?string
    {
        if ($w['status'] === 'active') {
            return t('wf.err.locked_active');
        }
        if (Repo::val("SELECT COUNT(*) FROM sys_workflow_instances WHERE workflow_id = ? AND status IN ('running','revision')", [$w['id']])) {
            return t('wf.err.has_running');
        }
        return null;
    }

    public function designAction($id = null)
    {
        $w = $this->loadWorkflow($id);
        if (!$w) {
            return $this->notFound();
        }
        $steps = Repo::all('SELECT * FROM sys_workflow_steps WHERE workflow_id = ? AND deleted_at IS NULL ORDER BY sort_order, id', [$w['id']]);
        $trs = Repo::all('SELECT * FROM sys_workflow_transitions WHERE workflow_id = ? AND deleted_at IS NULL ORDER BY from_step_id, sort_order, id', [$w['id']]);
        $editStep = ($sid = (int) $this->request->getQuery('step', 'int', 0)) ? Repo::find('sys_workflow_steps', $sid) : null;
        $editTr = ($tid = (int) $this->request->getQuery('tr', 'int', 0)) ? Repo::find('sys_workflow_transitions', $tid) : null;
        $policies = [];
        foreach (Repo::all("SELECT id, code, name FROM sys_approval_policies WHERE deleted_at IS NULL AND status = 'active' ORDER BY code") as $p) {
            $policies[$p['id']] = $p['code'] . ' · ' . $p['name'];
        }
        $lock = $this->editableReason($w);
        $this->render('sys_workflow/workflows/design', [
            'title' => t('wf.design') . ': ' . $w['name'], 'w' => $w, 'steps' => $steps, 'trs' => $trs, 'stepById' => array_column($steps, null, 'id'),
            'editStep' => $editStep && (int) $editStep['workflow_id'] === (int) $w['id'] ? $editStep : null,
            'editTr' => $editTr && (int) $editTr['workflow_id'] === (int) $w['id'] ? $editTr : null,
            'errors' => Workflow::validate((int) $w['id']), 'lock' => $lock, 'canEdit' => can('sys_workflow.workflows.edit') && !$lock,
            'opts' => Approvers::options(), 'policies' => $policies, 'stepTypes' => self::STEP_TYPES, 'ops' => self::OPS,
        ]);
    }

    private function backToDesign(int $id)
    {
        return $this->redirect('sys_workflow/workflows/design/' . $id);
    }

    private function guard(): ?array
    {
        $w = $this->request->isPost() ? $this->loadWorkflow($this->request->getPost('workflow_id', 'int')) : null;
        if (!$w) {
            $this->flash('danger', t('msg.not_found'));
            return null;
        }
        if ($lock = $this->editableReason($w)) {
            $this->flash('danger', $lock);
            return null;
        }
        return $w;
    }

    public function saveStepAction()
    {
        $w = $this->guard();
        if (!$w) {
            return $this->redirect('sys_workflow/workflows');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys_workflow_steps', $id) : null;
        if ($id && (!$old || (int) $old['workflow_id'] !== (int) $w['id'])) {
            return $this->backToDesign((int) $w['id']);
        }
        $type = (string) $this->post('step_type');
        $code = (string) $this->post('code');
        $name = (string) $this->post('name');
        $atype = (string) $this->post('assignee_type', 'none');
        if (!in_array($type, self::STEP_TYPES, true) || !in_array($atype, ['none', 'requester', 'user', 'role', 'node'], true) || $name === '' || !preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', $code)) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->backToDesign((int) $w['id']);
        }
        if (Repo::val('SELECT id FROM sys_workflow_steps WHERE workflow_id = ? AND code = ? AND deleted_at IS NULL AND id <> ?', [$w['id'], $code, $id])) {
            $this->flash('danger', t('msg.duplicate'));
            return $this->backToDesign((int) $w['id']);
        }
        if (in_array($type, ['start', 'end'], true) && ($old['step_type'] ?? null) !== $type
            && Repo::val('SELECT COUNT(*) FROM sys_workflow_steps WHERE workflow_id = ? AND step_type = ? AND deleted_at IS NULL AND id <> ?', [$w['id'], $type, $id]) && $type === 'start') {
            $this->flash('danger', t('wf.v.one_start'));
            return $this->backToDesign((int) $w['id']);
        }
        $aid = in_array($atype, ['user', 'role', 'node'], true) ? (int) $this->request->getPost('assignee_' . $atype, 'int', 0) : null;
        if ($type !== 'task') {
            [$atype, $aid] = ['none', null];
        }
        $policy = $type === 'approval' ? ((int) $this->request->getPost('policy_id', 'int', 0) ?: null) : null;
        $data = [
            'code' => $code, 'name' => $name, 'step_type' => $type, 'sort_order' => (int) $this->request->getPost('sort_order', 'int', 0),
            'assignee_type' => $atype, 'assignee_id' => $aid ?: null, 'policy_id' => $policy, 'description' => $this->post('description') ?: null,
        ];
        Logger::operation($id ? 'update' : 'create', 'workflow ' . $w['code'] . ' step ' . $code);
        $id ? Repo::update('sys_workflow_steps', $id, $data) : Repo::insert('sys_workflow_steps', ['workflow_id' => $w['id']] + $data);
        $this->flash('success', t('msg.saved'));
        return $this->backToDesign((int) $w['id']);
    }

    public function deleteStepAction()
    {
        $w = $this->guard();
        if (!$w) {
            return $this->redirect('sys_workflow/workflows');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $s = Repo::find('sys_workflow_steps', $id);
        if ($s && (int) $s['workflow_id'] === (int) $w['id']) {
            Logger::operation('delete', 'workflow ' . $w['code'] . ' step ' . $s['code']);
            foreach (Repo::all('SELECT id FROM sys_workflow_transitions WHERE (from_step_id = ? OR to_step_id = ?) AND deleted_at IS NULL', [$id, $id]) as $t) {
                Repo::softDelete('sys_workflow_transitions', (int) $t['id']);
            }
            Repo::softDelete('sys_workflow_steps', $id);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->backToDesign((int) $w['id']);
    }

    public function saveTransitionAction()
    {
        $w = $this->guard();
        if (!$w) {
            return $this->redirect('sys_workflow/workflows');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $from = Repo::find('sys_workflow_steps', (int) $this->request->getPost('from_step_id', 'int', 0));
        $to = Repo::find('sys_workflow_steps', (int) $this->request->getPost('to_step_id', 'int', 0));
        $action = (string) $this->post('action', 'next');
        $op = (string) $this->post('condition_op');
        $field = (string) $this->post('condition_field');
        $err = null;
        if (!$from || !$to || (int) $from['workflow_id'] !== (int) $w['id'] || (int) $to['workflow_id'] !== (int) $w['id']) {
            $err = t('msg.invalid_value');
        } elseif ($from['step_type'] === 'end' || $to['step_type'] === 'start') {
            $err = t('wf.err.bad_direction');
        } elseif (!in_array($action, ['next', 'approve', 'reject', 'revise'], true) || ($action !== 'next' && $from['step_type'] !== 'approval')) {
            $err = t('wf.err.bad_action');
        } elseif ($field !== '' && (!in_array($op, self::OPS, true) || !preg_match('/^[A-Za-z0-9_.]{1,60}$/', $field))) {
            $err = t('msg.invalid_value') . ' (condition)';
        }
        if ($err) {
            $this->flash('danger', $err);
            return $this->backToDesign((int) $w['id']);
        }
        $data = [
            'from_step_id' => $from['id'], 'to_step_id' => $to['id'], 'action' => $action, 'label' => $this->post('label') ?: null,
            'condition_field' => $field !== '' ? $field : null, 'condition_op' => $field !== '' ? $op : null,
            'condition_value' => $field !== '' ? (string) $this->post('condition_value', '') : null,
            'is_default' => $this->request->getPost('is_default') ? 1 : 0, 'sort_order' => (int) $this->request->getPost('sort_order', 'int', 0),
        ];
        Logger::operation($id ? 'update' : 'create', 'workflow ' . $w['code'] . ' transition ' . $from['code'] . '→' . $to['code']);
        $id ? Repo::update('sys_workflow_transitions', $id, $data) : Repo::insert('sys_workflow_transitions', ['workflow_id' => $w['id']] + $data);
        $this->flash('success', t('msg.saved'));
        return $this->backToDesign((int) $w['id']);
    }

    public function deleteTransitionAction()
    {
        $w = $this->guard();
        if (!$w) {
            return $this->redirect('sys_workflow/workflows');
        }
        $t = Repo::find('sys_workflow_transitions', (int) $this->request->getPost('id', 'int', 0));
        if ($t && (int) $t['workflow_id'] === (int) $w['id']) {
            Logger::operation('delete', 'workflow ' . $w['code'] . ' transition #' . $t['id']);
            Repo::softDelete('sys_workflow_transitions', (int) $t['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->backToDesign((int) $w['id']);
    }

    // ------------------------------------------------------------------ kich hoat / sao chep
    public function activateAction()
    {
        $w = $this->request->isPost() ? $this->loadWorkflow($this->request->getPost('id', 'int')) : null;
        if (!$w) {
            return $this->notFound();
        }
        if ($errs = Workflow::validate((int) $w['id'])) {
            $this->flash('danger', t('wf.err.invalid_design') . ' ' . implode(' · ', array_slice($errs, 0, 3)));
            return $this->backToDesign((int) $w['id']);
        }
        // moi (doc_type, pham vi) chi co 1 quy trinh hoat dong: tu ngung phien ban cu
        foreach (Repo::all("SELECT id FROM sys_workflow_workflows WHERE doc_type = ? AND (node_id <=> ?) AND status = 'active' AND id <> ? AND deleted_at IS NULL", [$w['doc_type'], $w['node_id'], $w['id']]) as $o) {
            Logger::operation('update', 'workflow auto-deactivate #' . $o['id']);
            Repo::update($this->table, (int) $o['id'], ['status' => 'inactive']);
        }
        Logger::operation('update', 'activate workflow ' . $w['code']);
        Repo::update($this->table, (int) $w['id'], ['status' => 'active']);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_workflow/workflows');
    }

    public function deactivateAction()
    {
        $w = $this->request->isPost() ? $this->loadWorkflow($this->request->getPost('id', 'int')) : null;
        if (!$w) {
            return $this->notFound();
        }
        Logger::operation('update', 'deactivate workflow ' . $w['code']);
        Repo::update($this->table, (int) $w['id'], ['status' => 'inactive']);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_workflow/workflows');
    }

    /** Sao chep thanh ban nhap moi (code_vN) de chinh sua ma khong anh huong ban dang chay. */
    public function copyAction()
    {
        $w = $this->request->isPost() ? $this->loadWorkflow($this->request->getPost('id', 'int')) : null;
        if (!$w) {
            return $this->notFound();
        }
        $base = preg_replace('/_v\d+$/', '', $w['code']);
        $n = 2;
        while (Repo::val('SELECT id FROM sys_workflow_workflows WHERE code = ?', [$base . '_v' . $n])) {
            $n++;
        }
        Repo::tx(function () use ($w, $base, $n, &$newId) {
            Logger::operation('create', 'copy workflow ' . $w['code']);
            $newId = Repo::insert($this->table, [
                'code' => $base . '_v' . $n, 'name' => $w['name'], 'doc_type' => $w['doc_type'], 'node_id' => $w['node_id'],
                'description' => $w['description'], 'version' => $n, 'status' => 'draft',
            ]);
            $map = [];
            foreach (Repo::all('SELECT * FROM sys_workflow_steps WHERE workflow_id = ? AND deleted_at IS NULL ORDER BY id', [$w['id']]) as $s) {
                $map[$s['id']] = Repo::insert('sys_workflow_steps', [
                    'workflow_id' => $newId, 'code' => $s['code'], 'name' => $s['name'], 'step_type' => $s['step_type'], 'sort_order' => $s['sort_order'],
                    'assignee_type' => $s['assignee_type'], 'assignee_id' => $s['assignee_id'], 'policy_id' => $s['policy_id'], 'description' => $s['description'],
                ]);
            }
            foreach (Repo::all('SELECT * FROM sys_workflow_transitions WHERE workflow_id = ? AND deleted_at IS NULL ORDER BY id', [$w['id']]) as $t) {
                if (isset($map[$t['from_step_id']], $map[$t['to_step_id']])) {
                    Repo::insert('sys_workflow_transitions', [
                        'workflow_id' => $newId, 'from_step_id' => $map[$t['from_step_id']], 'to_step_id' => $map[$t['to_step_id']], 'action' => $t['action'],
                        'label' => $t['label'], 'condition_field' => $t['condition_field'], 'condition_op' => $t['condition_op'],
                        'condition_value' => $t['condition_value'], 'is_default' => $t['is_default'], 'sort_order' => $t['sort_order'],
                    ]);
                }
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_workflow/workflows/design/' . $newId);
    }
}
