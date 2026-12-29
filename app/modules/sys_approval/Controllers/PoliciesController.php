<?php
declare(strict_types=1);

namespace App\Modules\Sys_approval\Controllers;

use App\Core\Approvers;
use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;

/** Chinh sach phe duyet: theo loai chung tu (+ pham vi node), gom nhieu cap voi tham quyen (nguoi/vai tro/don vi) va nguong so tien. */
class PoliciesController extends CrudController
{
    protected string $table = 'sys_approval_policies';
    protected string $permFunc = 'policies';
    protected string $titleKey = 'menu.policies';
    protected array $searchCols = ['t.code', 't.name', 't.doc_type'];
    protected string $orderBy = 't.doc_type, t.code';
    protected array $actionPerm = ['levels' => 'view', 'save-level' => 'edit', 'delete-level' => 'edit'];

    protected function scopeWhere(): array
    {
        return di('acl')->scopeSql($this->permCode($this->dispatcher->getActionName()), 't.node_id');
    }

    protected function selectSql(): string
    {
        return 't.*, n.code AS node_code, (SELECT COUNT(*) FROM sys_approval_policy_levels l WHERE l.policy_id = t.id AND l.deleted_at IS NULL) AS level_count';
    }

    protected function fromSql(): string
    {
        return '`sys_approval_policies` t LEFT JOIN sys_org_nodes n ON n.id = t.node_id';
    }

    protected function fields(): array
    {
        $editing = $this->request->getPost('id') || ($this->dispatcher->getParams()[0] ?? null);
        [$sw, $sb] = di('acl')->scopeSql('sys_approval.policies.' . ($editing ? 'edit' : 'add'), 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'doc_type', 'label' => 'field.doc_type', 'required' => true, 'help' => 'help.doc_type'],
            ['name' => 'node_id', 'label' => 'field.scope_node', 'type' => 'select', 'options' => $nodes, 'help' => 'help.policy_scope'],
            ['name' => 'allow_self_approve', 'label' => 'field.allow_self_approve', 'type' => 'checkbox', 'help' => 'help.allow_self_approve'],
            ['name' => 'description', 'label' => 'field.description', 'type' => 'textarea', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')], 'default' => 'active'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'doc_type', 'label' => 'field.doc_type'],
            ['type' => 'html', 'label' => 'field.scope_node', 'fn' => fn(array $r) => $r['node_code'] ? e($r['node_code']) : '<span class="badge text-bg-light">' . e(t('common.all_system')) . '</span>'],
            ['type' => 'html', 'label' => 'ap.levels', 'fn' => fn(array $r) => (int) $r['level_count']],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function rowActions(array $r): string
    {
        return '<a class="btn btn-sm btn-outline-info" href="' . e(url('sys_approval/policies/levels/' . $r['id'])) . '" title="' . e(t('ap.levels')) . '"><i class="bi bi-layers"></i></a> ';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $acl = di('acl');
        foreach (['code' => 50, 'doc_type' => 60] as $k => $max) {
            if (!preg_match('/^[A-Za-z0-9_.\-]{1,' . $max . '}$/', (string) ($data[$k] ?? ''))) {
                return t('msg.invalid_value') . " ($k)";
            }
        }
        $perm = 'sys_approval.policies.' . ($old ? 'edit' : 'add');
        $nid = !empty($data['node_id']) ? (int) $data['node_id'] : null;
        return ($nid === null ? $acl->scope($perm) !== null : !$acl->canNode($perm, $nid)) ? t('msg.forbidden') : null;
    }

    protected function canDelete(array $row): ?string
    {
        return Repo::val("SELECT COUNT(*) FROM sys_approval_requests WHERE policy_id = ? AND status = 'pending'", [$row['id']]) ? t('ap.err.policy_in_use') : null;
    }

    // ------------------------------------------------------------------ cac cap
    public function levelsAction($id = null)
    {
        $p = $this->findScoped((int) $id);
        if (!$p || $p['deleted_at'] !== null) {
            return $this->notFound();
        }
        $levels = Repo::all('SELECT * FROM sys_approval_policy_levels WHERE policy_id = ? AND deleted_at IS NULL ORDER BY level_no, id', [$p['id']]);
        $edit = ($lid = (int) $this->request->getQuery('level', 'int', 0)) ? Repo::find('sys_approval_policy_levels', $lid) : null;
        $this->render('sys_approval/policies/levels', [
            'title' => t('ap.levels') . ': ' . $p['name'], 'p' => $p, 'levels' => $levels,
            'edit' => $edit && (int) $edit['policy_id'] === (int) $p['id'] ? $edit : null, 'opts' => Approvers::options(),
            'canEdit' => can('sys_approval.policies.edit'),
        ]);
    }

    public function saveLevelAction()
    {
        $p = $this->request->isPost() ? $this->findScoped($this->request->getPost('policy_id', 'int')) : null;
        if (!$p || $p['deleted_at'] !== null) {
            return $this->notFound();
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys_approval_policy_levels', $id) : null;
        $type = (string) $this->post('approver_type');
        $aid = (int) $this->request->getPost('approver_' . $type, 'int', 0);
        $no = (int) $this->request->getPost('level_no', 'int', 0);
        $min = trim((string) $this->post('amount_min', ''));
        $name = (string) $this->post('name');
        $mode = (string) $this->post('mode', 'any');
        $err = null;
        if (($id && (!$old || (int) $old['policy_id'] !== (int) $p['id'])) || $no < 1 || $name === '' || !in_array($type, ['user', 'role', 'node'], true) || !$aid || !in_array($mode, ['any', 'all'], true)
            || ($min !== '' && (!is_numeric($min) || (float) $min < 0))) {
            $err = t('msg.invalid_value');
        } elseif (Repo::val('SELECT id FROM sys_approval_policy_levels WHERE policy_id = ? AND level_no = ? AND deleted_at IS NULL AND id <> ?', [$p['id'], $no, $id])) {
            $err = t('msg.duplicate') . ' (level ' . $no . ')';
        }
        if ($err) {
            $this->flash('danger', $err);
            return $this->redirect('sys_approval/policies/levels/' . $p['id']);
        }
        $data = ['level_no' => $no, 'name' => $name, 'approver_type' => $type, 'approver_id' => $aid, 'mode' => $mode, 'amount_min' => $min === '' ? null : $min];
        Logger::operation($id ? 'update' : 'create', 'policy ' . $p['code'] . ' level ' . $no);
        $id ? Repo::update('sys_approval_policy_levels', $id, $data) : Repo::insert('sys_approval_policy_levels', ['policy_id' => $p['id']] + $data);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_approval/policies/levels/' . $p['id']);
    }

    public function deleteLevelAction()
    {
        $p = $this->request->isPost() ? $this->findScoped($this->request->getPost('policy_id', 'int')) : null;
        $l = $p ? Repo::find('sys_approval_policy_levels', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$p || !$l || (int) $l['policy_id'] !== (int) $p['id']) {
            return $this->notFound();
        }
        Logger::operation('delete', 'policy ' . $p['code'] . ' level ' . $l['level_no']);
        Repo::softDelete('sys_approval_policy_levels', (int) $l['id']);
        $this->flash('success', t('msg.deleted'));
        return $this->redirect('sys_approval/policies/levels/' . $p['id']);
    }
}
