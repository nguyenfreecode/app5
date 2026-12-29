<?php
declare(strict_types=1);

namespace App\Modules\Sys_acl\Controllers;

use App\Core\CrudController;
use App\Core\Repo;

/** Gan nhieu vai tro cho nguoi dung, moi phan cong co pham vi: toan he thong hoac mot node (kem/khong kem don vi con). */
class UserrolesController extends CrudController
{
    protected string $table = 'sys_acl_user_roles';
    protected string $permFunc = 'userroles';
    protected string $titleKey = 'menu.userroles';
    protected array $searchCols = ['u.username', 'u.full_name', 'r.name', 'n.name'];
    protected string $orderBy = 'u.username, t.id';

    protected function selectSql(): string
    {
        return 't.*, u.username, u.full_name, r.name AS role_name, n.code AS node_code, n.name AS node_name';
    }

    protected function fromSql(): string
    {
        return '`sys_acl_user_roles` t JOIN sys_user_users u ON u.id = t.user_id JOIN sys_acl_roles r ON r.id = t.role_id LEFT JOIN sys_org_nodes n ON n.id = t.node_id';
    }

    protected function scopeWhere(): array
    {
        $s = di('acl')->scope($this->permCode($this->dispatcher->getActionName()));
        if ($s === null) {
            return ['1=1', []];
        }
        [$ph, $b] = Repo::in($s);
        return ["t.node_id IN ($ph)", $b];
    }

    private function perm(): string
    {
        $editing = $this->request->getPost('id') || ($this->dispatcher->getParams()[0] ?? null);
        return 'sys_acl.userroles.' . ($editing ? 'edit' : 'add');
    }

    protected function fields(): array
    {
        $acl = di('acl');
        [$sw, $sb] = $acl->scopeSql($this->perm(), 'n.id');
        // nguoi dung nam trong pham vi quan ly
        $scope = $acl->scope($this->perm());
        if ($scope === null) {
            $users = Repo::all('SELECT id, username, full_name FROM sys_user_users WHERE deleted_at IS NULL ORDER BY username');
        } else {
            [$ph, $b] = Repo::in($scope);
            $users = Repo::all("SELECT DISTINCT u.id, u.username, u.full_name FROM sys_user_users u JOIN sys_user_nodes un ON un.user_id = u.id WHERE u.deleted_at IS NULL AND un.node_id IN ($ph) ORDER BY u.username", $b);
        }
        $uo = [];
        foreach ($users as $u) {
            $uo[$u['id']] = $u['username'] . ' — ' . $u['full_name'];
        }
        $ro = [];
        foreach (Repo::all("SELECT id, code, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name") as $r) {
            if ($this->canAssignRole((int) $r['id'])) {
                $ro[$r['id']] = $r['name'] . ' (' . $r['code'] . ')';
            }
        }
        $no = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.node_type, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb) as $n) {
            $no[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'] . ' (' . t('node.' . $n['node_type']) . ')';
        }
        return [
            ['name' => 'user_id', 'label' => 'field.user', 'type' => 'select', 'required' => true, 'options' => $uo],
            ['name' => 'role_id', 'label' => 'field.role', 'type' => 'select', 'required' => true, 'options' => $ro],
            ['name' => 'node_id', 'label' => 'field.scope_node', 'type' => 'select', 'options' => $no, 'help' => 'help.scope_node'],
            ['name' => 'include_children', 'label' => 'field.include_children', 'type' => 'checkbox', 'default' => 1],
        ];
    }

    /** Khong duoc gan vai tro co quyen vuot qua quyen cua chinh minh (chong leo thang dac quyen). */
    private function canAssignRole(int $roleId): bool
    {
        $acl = di('acl');
        if ($acl->isSuper()) {
            return true;
        }
        [$codes, $super] = $acl->roleCodes($roleId);
        if ($super) {
            return false;
        }
        foreach ($codes as $c) {
            if (!$acl->can($c)) {
                return false;
            }
        }
        return true;
    }

    protected function columns(): array
    {
        return [
            ['type' => 'html', 'label' => 'field.user', 'fn' => fn(array $r) => e($r['username']) . ' <small class="text-muted">' . e($r['full_name']) . '</small>'],
            ['name' => 'role_name', 'label' => 'field.role'],
            ['type' => 'html', 'label' => 'field.scope_node', 'fn' => fn(array $r) => $r['node_id'] ? e($r['node_code'] . ' · ' . $r['node_name']) : '<span class="badge text-bg-danger">' . e(t('common.all_system')) . '</span>'],
            ['name' => 'include_children', 'label' => 'field.include_children', 'type' => 'bool'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $acl = di('acl');
        $uid = (int) $data['user_id'];
        $rid = (int) $data['role_id'];
        $nid = !empty($data['node_id']) ? (int) $data['node_id'] : null;
        if (!Repo::find('sys_user_users', $uid) || !$this->canAssignRole($rid)) {
            return t('msg.forbidden');
        }
        if ($nid === null && $acl->scope($this->perm()) !== null) {
            return t('msg.scope_global_forbidden');
        }
        if ($nid !== null && !$acl->canNode($this->perm(), $nid)) {
            return t('msg.forbidden');
        }
        if (!$acl->isSuper()) { // moi quyen cua vai tro phai nam trong pham vi cua nguoi gan tai don vi duoc gan
            $target = $nid === null ? null : (!empty($data['include_children']) ? Repo::descendantIds($nid) : [$nid]);
            foreach ($acl->roleCodes($rid)[0] as $code) {
                $mine = $acl->scope($code);
                if ($mine !== null && ($target === null || array_diff($target, $mine))) {
                    return t('msg.forbidden');
                }
            }
        }
        if ($uid === di('auth')->id() && !$acl->isSuper()) {
            return t('msg.cannot_assign_self');
        }
        $dup = Repo::val('SELECT id FROM sys_acl_user_roles WHERE user_id = ? AND role_id = ? AND (node_id <=> ?) AND deleted_at IS NULL AND id <> ?', [$uid, $rid, $nid, $old['id'] ?? 0]);
        return $dup ? t('msg.duplicate') : null;
    }
}
