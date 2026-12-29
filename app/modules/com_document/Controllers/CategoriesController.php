<?php
declare(strict_types=1);

namespace App\Modules\Com_document\Controllers;

use App\Core\CrudController;
use App\Core\Repo;

/** Danh muc (phan loai) tai lieu dang cay. */
class CategoriesController extends CrudController
{
    protected string $cfEntity = 'categories';
    protected string $table = 'com_document_categories';
    protected string $permFunc = 'categories';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.doc_categories';
    protected array $searchCols = ['t.code', 't.name', 't.description'];
    protected string $orderBy = 't.sort_order, t.code';

    protected function fields(): array
    {
        $editId = (int) $this->request->getPost('id', 'int', 0) ?: (int) ($this->dispatcher->getParams()[0] ?? 0);
        $parents = [];
        foreach (Repo::all('SELECT id, code, name FROM com_document_categories WHERE deleted_at IS NULL AND id <> ? ORDER BY code', [$editId]) as $r) {
            $parents[$r['id']] = $r['code'] . ' · ' . $r['name'];
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'parent_id', 'label' => 'field.parent', 'type' => 'select', 'options' => $parents],
            ['name' => 'sort_order', 'label' => 'field.sort', 'type' => 'number', 'default' => 0],
            ['name' => 'description', 'label' => 'field.description', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'default' => 'active', 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')]],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'field.parent', 'fn' => fn(array $r) => e((string) $r['parent_name'])],
            ['type' => 'html', 'label' => 'menu.documents', 'fn' => fn(array $r) => (int) $r['doc_count']],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function selectSql(): string
    {
        return 't.*, p.name AS parent_name, (SELECT COUNT(*) FROM com_document_documents d WHERE d.category_id = t.id AND d.deleted_at IS NULL) AS doc_count';
    }

    protected function fromSql(): string
    {
        return '`com_document_categories` t LEFT JOIN com_document_categories p ON p.id = t.parent_id';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', (string) $data['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        $cur = (int) ($data['parent_id'] ?? 0);
        $seen = [];
        while ($cur && !in_array($cur, $seen, true)) {
            if ($old && $cur === (int) $old['id']) {
                return t('msg.role_cycle');
            }
            $seen[] = $cur;
            $cur = (int) Repo::val('SELECT parent_id FROM com_document_categories WHERE id = ?', [$cur]);
        }
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        if (Repo::val('SELECT COUNT(*) FROM com_document_documents WHERE category_id = ? AND deleted_at IS NULL', [$row['id']])) {
            return t('dc.err.cat_in_use');
        }
        return Repo::val('SELECT COUNT(*) FROM com_document_categories WHERE parent_id = ? AND deleted_at IS NULL', [$row['id']]) ? t('msg.role_has_children') : null;
    }
}
