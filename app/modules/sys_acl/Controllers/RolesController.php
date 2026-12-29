<?php
declare(strict_types=1);

namespace App\Modules\Sys_acl\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;

/** Vai tro (co ke thua) + ma tran quyen module > chuc nang > thao tac (Xem, Them, Sua, Xoa, Duyet). */
class RolesController extends CrudController
{
    protected string $table = 'sys_acl_roles';
    protected string $permFunc = 'roles';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.roles';
    protected array $searchCols = ['t.code', 't.name', 't.description'];
    protected string $orderBy = 't.id';
    protected array $actionPerm = ['permissions' => 'view', 'save-permissions' => 'edit'];

    protected function fields(): array
    {
        $editId = (int) $this->request->getPost('id', 'int', 0) ?: (int) ($this->dispatcher->getParams()[0] ?? 0);
        $parents = [];
        foreach (Repo::all('SELECT id, code, name FROM sys_acl_roles WHERE deleted_at IS NULL AND id <> ? ORDER BY name', [$editId]) as $r) {
            $parents[$r['id']] = $r['name'] . ' (' . $r['code'] . ')';
        }
        $f = [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'description', 'label' => 'field.description', 'type' => 'textarea', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')], 'default' => 'active'],
        ];
        if (di('acl')->isSuper()) { // chi super admin duoc dat ke thua / toan quyen (tranh leo thang dac quyen)
            $f[] = ['name' => 'parent_id', 'label' => 'field.parent_role', 'type' => 'select', 'options' => $parents, 'help' => 'help.role_parent'];
            $f[] = ['name' => 'is_super', 'label' => 'field.is_super', 'type' => 'checkbox', 'help' => 'help.is_super'];
        }
        return $f;
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'field.parent_role', 'fn' => fn(array $r) => e((string) $r['parent_name'])],
            ['type' => 'html', 'label' => 'menu.permissions', 'fn' => fn(array $r) => (int) $r['is_super'] ? '<span class="badge text-bg-danger">' . e(t('field.is_super')) . '</span>' : (int) $r['perm_count']],
            ['type' => 'html', 'label' => 'field.users', 'fn' => fn(array $r) => (int) $r['user_count']],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function selectSql(): string
    {
        return 't.*, p.name AS parent_name, (SELECT COUNT(*) FROM sys_acl_role_permissions rp WHERE rp.role_id = t.id) AS perm_count,
                (SELECT COUNT(DISTINCT ur.user_id) FROM sys_acl_user_roles ur WHERE ur.role_id = t.id AND ur.deleted_at IS NULL) AS user_count';
    }

    protected function fromSql(): string
    {
        return '`sys_acl_roles` t LEFT JOIN sys_acl_roles p ON p.id = t.parent_id';
    }

    protected function rowActions(array $r): string
    {
        return '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_acl/roles/permissions/' . $r['id'])) . '" title="' . e(t('menu.permissions')) . '"><i class="bi bi-shield-check"></i></a> ';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if ($old && !di('acl')->isSuper() && (int) $old['is_super']) {
            return t('msg.forbidden');
        }
        if (!empty($data['parent_id'])) {
            // chong vong lap ke thua
            $cur = (int) $data['parent_id'];
            $seen = [];
            while ($cur && !in_array($cur, $seen, true)) {
                if ($old && $cur === (int) $old['id']) {
                    return t('msg.role_cycle');
                }
                $seen[] = $cur;
                $cur = (int) Repo::val('SELECT parent_id FROM sys_acl_roles WHERE id = ?', [$cur]);
            }
        }
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        if ((int) $row['is_system']) {
            return t('msg.role_system');
        }
        if (Repo::val('SELECT COUNT(*) FROM sys_acl_user_roles WHERE role_id = ? AND deleted_at IS NULL', [$row['id']])) {
            return t('msg.role_in_use');
        }
        if (Repo::val('SELECT COUNT(*) FROM sys_acl_roles WHERE parent_id = ? AND deleted_at IS NULL', [$row['id']])) {
            return t('msg.role_has_children');
        }
        return null;
    }

    public function permissionsAction($id = null)
    {
        $role = Repo::find($this->table, (int) $id);
        if (!$role) {
            return $this->notFound();
        }
        $own = array_map('intval', array_column(Repo::all('SELECT permission_id FROM sys_acl_role_permissions WHERE role_id = ?', [$role['id']]), 'permission_id'));
        // quyen ke thua tu cac vai tro cha
        $inherit = [];
        $cur = (int) $role['parent_id'];
        $seen = [];
        while ($cur && !in_array($cur, $seen, true)) {
            $seen[] = $cur;
            foreach (Repo::all('SELECT permission_id FROM sys_acl_role_permissions WHERE role_id = ?', [$cur]) as $r) {
                $inherit[(int) $r['permission_id']] = true;
            }
            $cur = (int) Repo::val('SELECT parent_id FROM sys_acl_roles WHERE id = ?', [$cur]);
        }
        $perms = Repo::all('SELECT id, module, function_code, action, code FROM sys_acl_permissions WHERE deleted_at IS NULL ORDER BY module, function_code, FIELD(action, \'view\',\'add\',\'edit\',\'delete\',\'approve\')');
        $matrix = [];
        foreach ($perms as $p) {
            $matrix[$p['module']][$p['function_code']][$p['action']] = $p;
        }
        $this->render('sys_acl/roles/permissions', [
            'title' => t('menu.permissions') . ': ' . $role['name'], 'role' => $role, 'matrix' => $matrix, 'own' => $own, 'inherit' => $inherit,
            'actions' => ['view', 'add', 'edit', 'delete', 'approve'], 'canEdit' => can('sys_acl.roles.edit') && ((int) $role['is_super'] === 0),
            'menu' => di('menu'),
        ]);
    }

    public function savePermissionsAction()
    {
        $role = $this->request->isPost() ? Repo::find($this->table, (int) $this->request->getPost('id', 'int')) : null;
        if (!$role || (int) $role['is_super']) {
            return $this->notFound();
        }
        $acl = di('acl');
        $submitted = array_map('intval', (array) ($_POST['perm'] ?? []));
        $oldIds = array_map('intval', array_column(Repo::all('SELECT permission_id FROM sys_acl_role_permissions WHERE role_id = ?', [$role['id']]), 'permission_id'));
        $valid = Repo::all('SELECT id, code FROM sys_acl_permissions WHERE deleted_at IS NULL');
        $codeById = array_column($valid, 'code', 'id');
        $newIds = [];
        foreach ($submitted as $pid) {
            if (!isset($codeById[$pid])) {
                continue;
            }
            // khong cho cap quyen ma chinh minh khong co (tranh leo thang), tru khi la super admin
            if (!$acl->isSuper() && $acl->scope($codeById[$pid]) !== null && !in_array($pid, $oldIds, true)) {
                continue;
            }
            $newIds[] = $pid;
        }
        // quyen cu ma nguoi thao tac khong co: giu nguyen (khong duoc go)
        if (!$acl->isSuper()) {
            foreach ($oldIds as $pid) {
                if (isset($codeById[$pid]) && $acl->scope($codeById[$pid]) !== null && !in_array($pid, $newIds, true)) {
                    $newIds[] = $pid;
                }
            }
        }
        $newIds = array_values(array_unique($newIds));
        Repo::exec('DELETE FROM sys_acl_role_permissions WHERE role_id = ?', [$role['id']]);
        foreach ($newIds as $pid) {
            Repo::exec('INSERT INTO sys_acl_role_permissions (role_id, permission_id) VALUES (?, ?)', [$role['id'], $pid]);
        }
        $codes = fn(array $ids) => array_values(array_filter(array_map(fn($i) => $codeById[$i] ?? null, $ids)));
        $before = $codes($oldIds);
        $after = $codes($newIds);
        sort($before);
        sort($after);
        if ($before !== $after) {
            Logger::operation('update', 'update permissions of role ' . $role['code']);
            Logger::data('sys_acl_role_permissions', $role['id'], 'update', ['permissions' => $before], ['permissions' => $after]);
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_acl/roles/permissions/' . $role['id']);
    }
}
