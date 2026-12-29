<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Repo;
use App\Modules\Sys_masterdata\Svc;

/** sys_masterdata - Muc danh muc. Khoa: "LOAI/MA" (vd UNIT/KG). Moi quy tac ghi nam o Sys_masterdata\Svc. */
final class CatalogItemsEntity extends IoEntity
{
    public function key(): string { return 'sys_masterdata.items'; }
    public function labelKey(): string { return 'menu.sys_masterdata_items'; }
    public function permBase(): string { return 'sys_masterdata.items'; }
    public function naturalKey(): string { return 'ref'; }

    /** Du lieu dung chung: ghi can quyen pham vi toan he thong (nhu man hinh nhap tay). */
    public function canImport(string $action): bool
    {
        $code = 'sys_masterdata.items.' . ($action === 'insert' ? 'add' : 'edit');
        return can($code) && di('acl')->scope($code) === null;
    }

    public function columns(): array
    {
        return [
            'ref' => ['label' => 'mdm.io.ref', 'type' => 'text', 'required' => true, 'max' => 91, 'sample' => 'UNIT/ROLL'],
            'name' => ['label' => 'field.name', 'type' => 'text', 'required' => true, 'max' => 200, 'sample' => 'cuộn'],
            'parent_code' => ['label' => 'rpt.f.parent_code', 'type' => 'text', 'max' => 50],
            'short_name' => ['label' => 'mdm.short_name', 'type' => 'text', 'max' => 50],
            'sort_order' => ['label' => 'field.sort', 'type' => 'number', 'sample' => '0'],
            'status' => ['label' => 'field.status', 'type' => 'enum', 'enum' => ['active' => 'status.active', 'inactive' => 'status.inactive'], 'sample' => 'active'],
        ];
    }

    public function load(array $filters, int $limit): array
    {
        $where = ['t.deleted_at IS NULL'];
        $bind = [];
        if (!empty($filters['status'])) {
            $where[] = 't.status = ?';
            $bind[] = $filters['status'];
        }
        return Repo::all("SELECT CONCAT(c.code, '/', t.code) AS ref, t.name, p.code AS parent_code, t.short_name, t.sort_order, t.status
                            FROM sys_masterdata_items t JOIN sys_masterdata_catalogs c ON c.id = t.catalog_id AND c.deleted_at IS NULL LEFT JOIN sys_masterdata_items p ON p.id = t.parent_id
                           WHERE " . implode(' AND ', $where) . ' ORDER BY c.code, t.sort_order, t.code LIMIT ' . (int) $limit, $bind);
    }

    public function filters(): array
    {
        return ['status' => 'field.status'];
    }

    /** @return array{0:?array,1:string} [loai danh muc, ma muc] */
    private function split(string $ref): array
    {
        [$cat, $code] = array_pad(explode('/', strtoupper($ref), 2), 2, '');
        return [Svc::catalog($cat), $code];
    }

    public function find(string $key): ?array
    {
        [$catalog, $code] = $this->split($key);
        $r = $catalog ? Repo::one('SELECT * FROM sys_masterdata_items WHERE catalog_id = ? AND code = ?', [$catalog['id'], $code]) : null;
        if ($r) {
            $r['_deleted'] = $r['deleted_at'] !== null;
        }
        return $r;
    }

    /** Du lieu cho Svc: cot khong co trong file giu nguyen gia tri cu. */
    private function input(array $catalog, string $code, array $row, ?array $old): array
    {
        $parent = null;
        if (array_key_exists('parent_code', $row)) {
            if ($row['parent_code'] !== '') {
                $parent = Repo::val('SELECT id FROM sys_masterdata_items WHERE catalog_id = ? AND code = ? AND deleted_at IS NULL', [$catalog['id'], strtoupper((string) $row['parent_code'])]);
                if (!$parent) {
                    throw new \RuntimeException(t('mdm.err.parent'));
                }
            }
        } else {
            $parent = $old['parent_id'] ?? null;
        }
        $pick = fn(string $k) => isset($row[$k]) && $row[$k] !== '' ? $row[$k] : ($old[$k] ?? '');
        return ['code' => $code, 'name' => $pick('name'), 'parent_id' => $parent, 'short_name' => array_key_exists('short_name', $row) ? $row['short_name'] : ($old['short_name'] ?? ''),
            'description' => $old['description'] ?? '', 'sort_order' => $pick('sort_order'), 'status' => $pick('status') ?: 'active', 'attrs' => []];
    }

    public function check(array $row, ?array $existing, string $action, array &$ctx): ?string
    {
        [$catalog, $code] = $this->split((string) ($row['ref'] ?? ''));
        if (!$catalog || $code === '') {
            return t('msg.invalid_value') . ' (' . t('mdm.io.ref') . ')';
        }
        if (!Svc::canEdit((int) $catalog['id'])) {
            return t('mdm.err.catalog_role');
        }
        try {
            // nhap hang loat khong co buoc xac nhan: ten gan giong duoc chap nhan, trung khop van bi chan neu loai dat 'block'
            $data = Svc::prepare($catalog, $this->input($catalog, $code, $row, $existing), $existing, true);
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }
        if ($catalog['name_check'] === 'block') {
            $k = $catalog['id'] . '|' . ((int) $catalog['is_tree'] ? (string) $data['parent_id'] : '') . '|' . $data['name_norm'];
            if (isset($ctx['names'][$k]) && $ctx['names'][$k] !== $code) {
                return t('mdm.err.name_taken', ['code' => $ctx['names'][$k], 'name' => $data['name']]);
            }
            $ctx['names'][$k] = $code;
        }
        return null;
    }

    public function insert(array $row): int
    {
        [$catalog, $code] = $this->split((string) $row['ref']);
        return Svc::saveItem((int) $catalog['id'], $this->input($catalog, $code, $row, null), [], 0, true);
    }

    public function update(array $existing, array $row): void
    {
        [$catalog, $code] = $this->split((string) $row['ref']);
        Svc::saveItem((int) $catalog['id'], $this->input($catalog, $code, $row, $existing), [], (int) $existing['id'], true);
    }
}
