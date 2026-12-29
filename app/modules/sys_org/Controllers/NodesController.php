<?php
declare(strict_types=1);

namespace App\Modules\Sys_org\Controllers;

use App\Core\CrudController;
use App\Core\Repo;

/**
 * Cay to chuc: Cong ty > Chi nhanh > Bo phan > Nhom, tat ca trong bang sys_org_nodes.
 * Moi node co path ('/1/3/7/') de truy van nhanh toan bo con chau; du lieu nghiep vu gan voi node_id.
 */
class NodesController extends CrudController
{
    protected string $cfEntity = 'nodes';
    protected string $table = 'sys_org_nodes';
    protected string $permFunc = 'nodes';
    protected string $titleKey = 'menu.nodes';
    protected array $searchCols = ['t.code', 't.name'];
    protected string $orderBy = 't.path';
    private const CHILD_TYPE = ['company' => 'branch', 'branch' => 'department', 'department' => 'group'];
    private ?array $oldRow = null;
    private ?array $parentRow = null;

    protected function scopeWhere(): array
    {
        return di('acl')->scopeSql($this->permCode($this->dispatcher->getActionName()), 't.id');
    }

    private function typeLabel(string $type): string
    {
        return t('node.' . $type);
    }

    /** Danh sach node co the lam cha (khong phai nhom), loai tru node dang sua va con chau cua no. */
    private function parentOptions(?array $editing): array
    {
        [$sw, $sb] = di('acl')->scopeSql('sys_org.nodes.add', 't.id');
        $rows = Repo::all("SELECT t.id, t.code, t.name, t.node_type, t.level, t.path FROM sys_org_nodes t WHERE t.deleted_at IS NULL AND t.node_type <> 'group' AND $sw ORDER BY t.path", $sb);
        $exclude = $editing ? Repo::descendantIds((int) $editing['id']) : [];
        $opts = [];
        foreach ($rows as $r) {
            if (in_array((int) $r['id'], $exclude, true)) {
                continue;
            }
            $opts[$r['id']] = str_repeat('— ', max(0, (int) $r['level'] - 1)) . $r['code'] . ' · ' . $r['name'] . ' (' . $this->typeLabel($r['node_type']) . ')';
        }
        return $opts;
    }

    protected function fields(): array
    {
        $editId = (int) $this->request->getPost('id', 'int', 0) ?: (int) ($this->dispatcher->getParams()[0] ?? 0);
        $editing = $editId ? Repo::find($this->table, $editId, true) : null;
        return [
            ['name' => 'parent_id', 'label' => 'field.parent', 'type' => 'select', 'options' => $this->parentOptions($editing), 'help' => 'help.node_parent'],
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'sort_order', 'label' => 'field.sort_order', 'type' => 'number', 'default' => 0],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true,
                'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')], 'default' => 'active'],
            ['name' => 'note', 'label' => 'field.note', 'type' => 'textarea', 'nullable' => true],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'field.type', 'fn' => fn(array $r) => e($this->typeLabel($r['node_type']))],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    public function indexAction()
    {
        if ($this->request->getQuery('trash', 'int', 0)) {
            return parent::indexAction();
        }
        [$sw, $sb] = $this->scopeWhere();
        $rows = Repo::all(
            "SELECT t.*, (SELECT COUNT(*) FROM sys_user_nodes un JOIN sys_user_users u ON u.id = un.user_id AND u.deleted_at IS NULL WHERE un.node_id = t.id) AS user_count
               FROM sys_org_nodes t WHERE t.deleted_at IS NULL AND $sw", $sb);
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $byParent = [];
        $ids = array_column($rows, 'id');
        foreach ($rows as $r) {
            $p = $r['parent_id'] && in_array($r['parent_id'], $ids) ? (int) $r['parent_id'] : 0;
            $byParent[$p][] = $r;
        }
        $flat = [];
        $walk = function (int $pid, int $depth) use (&$walk, &$flat, $byParent) {
            $list = $byParent[$pid] ?? [];
            usort($list, fn($a, $b) => [$a['sort_order'], $a['name']] <=> [$b['sort_order'], $b['name']]);
            foreach ($list as $n) {
                $n['depth'] = $depth;
                $flat[] = $n;
                $walk((int) $n['id'], $depth + 1);
            }
        };
        $walk(0, 0);
        if ($q !== '') {
            $flat = array_values(array_filter($flat, fn($n) => stripos($n['code'] . ' ' . $n['name'], $q) !== false));
        }
        $this->render('sys_org/nodes/index', ['title' => t($this->titleKey), 'nodes' => $flat, 'q' => $q, 'childType' => self::CHILD_TYPE]);
    }

    public function createAction()
    {
        $parent = (int) $this->request->getQuery('parent', 'int', 0);
        $this->showForm(null, $parent ? ['parent_id' => $parent] : []);
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $this->oldRow = $old;
        $this->parentRow = null;
        $acl = di('acl');
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', (string) ($data['code'] ?? ''))) {
            return t('msg.invalid_value') . ' (code)';
        }
        $data['code'] = strtoupper($data['code']);
        $pid = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($pid === null) {
            $type = 'company';
            if ($acl->scope('sys_org.nodes.' . ($old ? 'edit' : 'add')) !== null) {
                return t('msg.node_root_forbidden');
            }
        } else {
            $parent = Repo::find($this->table, $pid);
            if (!$parent) {
                return t('msg.invalid_value') . ' (parent)';
            }
            $type = self::CHILD_TYPE[$parent['node_type']] ?? null;
            if (!$type) {
                return t('msg.node_group_no_children');
            }
            if (!$acl->canNode('sys_org.nodes.' . ($old ? 'edit' : 'add'), $pid)) {
                return t('msg.forbidden');
            }
            if ($old && in_array($pid, Repo::descendantIds((int) $old['id']), true)) {
                return t('msg.node_cycle');
            }
            $this->parentRow = $parent;
        }
        if ($old && $old['node_type'] !== $type) {
            return t('msg.node_type_locked');
        }
        $data['node_type'] = $type;
        $data['level'] = $this->parentRow ? (int) $this->parentRow['level'] + 1 : 1;
        $data['path'] = $old['path'] ?? '/';
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        $newPath = ($this->parentRow['path'] ?? '/') . $id . '/';
        $oldPath = $this->oldRow['path'] ?? null;
        if ($newPath === $oldPath) {
            return;
        }
        Repo::update($this->table, $id, ['path' => $newPath]);
        if ($oldPath && $oldPath !== '/') {
            // chuyen node sang cha khac: cap nhat path + level cua toan bo con chau
            $delta = (int) $data['level'] - (int) $this->oldRow['level'];
            Repo::exec('UPDATE sys_org_nodes SET path = CONCAT(?, SUBSTRING(path, ?)), level = level + ? WHERE path LIKE ? AND id <> ?',
                [$newPath, strlen($oldPath) + 1, $delta, Repo::likeEscape($oldPath) . '%', $id]);
        }
    }

    protected function canDelete(array $row): ?string
    {
        if (Repo::val('SELECT COUNT(*) FROM sys_org_nodes WHERE parent_id = ? AND deleted_at IS NULL', [$row['id']])) {
            return t('msg.node_has_children');
        }
        if (Repo::val('SELECT COUNT(*) FROM sys_user_nodes un JOIN sys_user_users u ON u.id = un.user_id AND u.deleted_at IS NULL WHERE un.node_id = ?', [$row['id']])) {
            return t('msg.node_has_users');
        }
        return null;
    }
}
