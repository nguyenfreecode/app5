<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Repo;

/** sys_org - Cay to chuc. Cha tham chieu bang parent_code (phai co truoc con trong file). */
final class NodesEntity extends IoEntity
{
    private const CHILD_TYPE = ['company' => 'branch', 'branch' => 'department', 'department' => 'group'];

    public function key(): string { return 'sys_org.nodes'; }
    public function labelKey(): string { return 'menu.nodes'; }
    public function permBase(): string { return 'sys_org.nodes'; }
    public function naturalKey(): string { return 'code'; }

    public function columns(): array
    {
        return [
            'code' => ['label' => 'field.code', 'type' => 'text', 'required' => true, 'max' => 50, 'sample' => 'ABC-HN'],
            'name' => ['label' => 'field.name', 'type' => 'text', 'required' => true, 'max' => 200, 'sample' => 'Chi nhánh Hà Nội'],
            'parent_code' => ['label' => 'io.col.parent_code', 'type' => 'text', 'max' => 50, 'sample' => 'ABC'],
            'node_type' => ['label' => 'field.type', 'type' => 'text', 'import' => false],
            'sort_order' => ['label' => 'field.sort', 'type' => 'number', 'sample' => '0'],
            'status' => ['label' => 'field.status', 'type' => 'enum', 'enum' => ['active' => 'status.active', 'inactive' => 'status.inactive'], 'sample' => 'active'],
            'note' => ['label' => 'field.note', 'type' => 'text', 'max' => 500],
        ];
    }

    public function load(array $filters, int $limit): array
    {
        [$sw, $sb] = di('acl')->scopeSql('sys_org.nodes.view', 't.id');
        $where = ["t.deleted_at IS NULL", $sw];
        $bind = $sb;
        if (!empty($filters['status'])) {
            $where[] = 't.status = ?';
            $bind[] = $filters['status'];
        }
        return Repo::all('SELECT t.code, t.name, p.code AS parent_code, t.node_type, t.sort_order, t.status, t.note FROM sys_org_nodes t LEFT JOIN sys_org_nodes p ON p.id = t.parent_id
                           WHERE ' . implode(' AND ', $where) . ' ORDER BY t.path LIMIT ' . (int) $limit, $bind);
    }

    public function filters(): array
    {
        return ['status' => 'field.status'];
    }

    public function find(string $key): ?array
    {
        $r = Repo::one('SELECT * FROM sys_org_nodes WHERE code = ?', [strtoupper($key)]);
        if ($r) {
            $r['_deleted'] = $r['deleted_at'] !== null;
            $r['parent_code'] = $r['parent_id'] ? Repo::val('SELECT code FROM sys_org_nodes WHERE id = ?', [$r['parent_id']]) : '';
        }
        return $r;
    }

    public function check(array $row, ?array $existing, string $action, array &$ctx): ?string
    {
        $acl = di('acl');
        if (isset($row['code']) && !preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', (string) $row['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        $code = strtoupper((string) ($row['code'] ?? ''));
        $parentCode = array_key_exists('parent_code', $row) ? strtoupper((string) $row['parent_code']) : ($existing['parent_code'] ?? '');
        // cha: trong CSDL hoac duoc tao truoc do trong cung file
        $parent = null;
        if ($parentCode !== '') {
            if ($parentCode === $code) {
                return t('msg.node_cycle');
            }
            $parent = $ctx['pending'][$parentCode] ?? null;
            if (!$parent) {
                $parent = Repo::one('SELECT id, node_type, path, level FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL', [$parentCode]);
            }
            if (!$parent) {
                return t('io.err.parent_not_found', ['code' => $parentCode]);
            }
            if (!isset(self::CHILD_TYPE[$parent['node_type']])) {
                return t('msg.node_group_no_children');
            }
            $type = self::CHILD_TYPE[$parent['node_type']];
            $scopeNode = isset($parent['id']) && $parent['id'] ? (int) $parent['id'] : 0;
            if ($scopeNode && !$acl->canNode($action === 'insert' ? 'sys_org.nodes.add' : 'sys_org.nodes.edit', $scopeNode)) {
                return t('msg.forbidden');
            }
        } else {
            $type = 'company';
            if ($acl->scope('sys_org.nodes.' . ($action === 'insert' ? 'add' : 'edit')) !== null) {
                return t('msg.node_root_forbidden');
            }
        }
        if ($action === 'update') {
            if (!$acl->canNode('sys_org.nodes.edit', (int) $existing['id'])) {
                return t('msg.forbidden');
            }
            if ($existing['node_type'] !== $type) {
                return t('msg.node_type_locked');
            }
            if ((string) $existing['parent_code'] !== $parentCode) {
                return t('io.err.move_not_supported');
            }
        }
        $ctx['pending'][$code] = ['id' => $existing['id'] ?? 0, 'node_type' => $type, 'path' => $existing['path'] ?? '/', 'level' => $existing['level'] ?? 0];
        return null;
    }

    public function insert(array $row): int
    {
        $code = strtoupper((string) $row['code']);
        $parent = !empty($row['parent_code']) ? Repo::one('SELECT id, node_type, path, level FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL', [strtoupper((string) $row['parent_code'])]) : null;
        $type = $parent ? self::CHILD_TYPE[$parent['node_type']] : 'company';
        $id = Repo::insert('sys_org_nodes', [
            'parent_id' => $parent['id'] ?? null, 'node_type' => $type, 'code' => $code, 'name' => $row['name'], 'path' => '/', 'level' => $parent ? (int) $parent['level'] + 1 : 1,
            'sort_order' => (int) ($row['sort_order'] ?? 0), 'status' => $row['status'] ?? 'active', 'note' => ($row['note'] ?? '') !== '' ? $row['note'] : null,
        ]);
        Repo::update('sys_org_nodes', $id, ['path' => ($parent['path'] ?? '/') . $id . '/']);
        return $id;
    }

    public function update(array $existing, array $row): void
    {
        $upd = [];
        foreach (['name', 'status'] as $k) {
            if (isset($row[$k]) && $row[$k] !== '') {
                $upd[$k] = $row[$k];
            }
        }
        if (isset($row['sort_order']) && $row['sort_order'] !== '') {
            $upd['sort_order'] = (int) $row['sort_order'];
        }
        if (array_key_exists('note', $row)) {
            $upd['note'] = $row['note'] !== '' ? $row['note'] : null;
        }
        if ($upd) {
            Repo::update('sys_org_nodes', (int) $existing['id'], $upd);
        }
    }
}
