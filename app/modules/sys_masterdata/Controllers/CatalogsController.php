<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_masterdata\Svc;

/** Loai danh muc: ma, phan loai, quy tac ma / trung ten, thuoc tinh rieng, vai tro duoc sua. */
class CatalogsController extends CrudController
{
    protected string $table = 'sys_masterdata_catalogs';
    protected string $permFunc = 'catalogs';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.sys_masterdata_catalogs';
    protected array $searchCols = ['t.code', 't.name', 't.description'];
    protected string $orderBy = 't.sort_order, t.code';
    protected array $actionPerm = ['config' => 'view', 'attr-save' => 'edit', 'attr-delete' => 'edit', 'roles-save' => 'edit'];
    protected array $postOnly = ['attr-save', 'attr-delete', 'roles-save'];

    private const CATEGORIES = ['geo', 'measure', 'finance', 'organization', 'other'];

    private function categories(): array
    {
        $out = [];
        foreach (self::CATEGORIES as $c) {
            $out[$c] = t('mdm.cat.' . $c);
        }
        return $out;
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'category', 'label' => 'mdm.category', 'type' => 'select', 'required' => true, 'default' => 'other', 'options' => $this->categories()],
            ['name' => 'is_tree', 'label' => 'mdm.is_tree', 'type' => 'checkbox'],
            ['name' => 'code_pattern', 'label' => 'mdm.code_pattern', 'nullable' => true, 'help' => 'mdm.help.code_pattern'],
            ['name' => 'code_prefix', 'label' => 'mdm.code_prefix', 'nullable' => true, 'help' => 'mdm.help.code_auto'],
            ['name' => 'code_digits', 'label' => 'mdm.code_digits', 'type' => 'number', 'default' => 0],
            ['name' => 'name_check', 'label' => 'mdm.name_check', 'type' => 'select', 'required' => true, 'default' => 'warn',
                'options' => ['off' => t('mdm.check.off'), 'warn' => t('mdm.check.warn'), 'block' => t('mdm.check.block')]],
            ['name' => 'sort_order', 'label' => 'field.sort', 'type' => 'number', 'default' => 0],
            ['name' => 'description', 'label' => 'field.description', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'default' => 'active', 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')]],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'mdm.category', 'fn' => fn(array $r) => e(t('mdm.cat.' . $r['category']))],
            ['name' => 'is_tree', 'label' => 'mdm.is_tree', 'type' => 'bool'],
            ['type' => 'html', 'label' => 'mdm.items', 'fn' => fn(array $r) => can('sys_masterdata.items.view')
                ? '<a href="' . url('sys_masterdata/items') . '?catalog=' . e(rawurlencode($r['code'])) . '">' . (int) $r['item_count'] . '</a>' : (string) (int) $r['item_count']],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function selectSql(): string
    {
        return 't.*, (SELECT COUNT(*) FROM sys_masterdata_items i WHERE i.catalog_id = t.id AND i.deleted_at IS NULL) AS item_count';
    }

    protected function rowActions(array $row): string
    {
        return '<a href="' . url('sys_masterdata/catalogs/config/' . (int) $row['id']) . '" class="btn btn-sm btn-outline-secondary" title="' . e(t('mdm.config')) . '"><i class="bi bi-sliders"></i></a> ';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $data['code'] = strtoupper((string) ($data['code'] ?? $old['code']));
        if (!preg_match('/^[A-Z][A-Z0-9_]{1,39}$/', $data['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        if ($old && (int) $old['is_system'] && $data['code'] !== $old['code']) {
            return t('mdm.err.system');
        }
        $p = (string) ($data['code_pattern'] ?? '');
        if ($p !== '' && @preg_match('~^(?:' . str_replace('~', '\~', $p) . ')$~u', '') === false) {
            return t('msg.invalid_value') . ' (' . t('mdm.code_pattern') . ')';
        }
        if ((int) $data['code_digits'] < 0 || (int) $data['code_digits'] > 10) {
            return t('msg.invalid_value') . ' (' . t('mdm.code_digits') . ')';
        }
        if ($old && !$data['is_tree'] && Repo::val('SELECT COUNT(*) FROM sys_masterdata_items WHERE catalog_id = ? AND parent_id IS NOT NULL AND deleted_at IS NULL', [$old['id']])) {
            return t('mdm.err.has_children');
        }
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        if ((int) $row['is_system']) {
            return t('mdm.err.system');
        }
        if (Repo::val('SELECT COUNT(*) FROM sys_masterdata_items WHERE catalog_id = ? AND deleted_at IS NULL', [$row['id']])) {
            return t('mdm.err.catalog_has_items');
        }
        return Repo::val('SELECT COUNT(*) FROM sys_masterdata_reltypes WHERE (from_catalog_id = ? OR to_catalog_id = ?) AND deleted_at IS NULL', [$row['id'], $row['id']]) ? t('mdm.err.has_relations') : null;
    }

    public function configAction($id = null)
    {
        $c = Repo::find('sys_masterdata_catalogs', (int) $id);
        if (!$c) {
            return $this->notFound();
        }
        $this->render('sys_masterdata/catalogs/config', [
            'title' => $c['code'] . ' · ' . $c['name'], 'c' => $c, 'attrs' => Svc::attrs((int) $c['id']),
            'edit' => Repo::one('SELECT * FROM sys_masterdata_attrs WHERE id = ? AND catalog_id = ? AND deleted_at IS NULL', [(int) $this->request->getQuery('attr', 'int', 0), $c['id']]),
            'roles' => Repo::all('SELECT id, code, name FROM sys_acl_roles WHERE deleted_at IS NULL AND is_super = 0 ORDER BY code'),
            'picked' => array_map('intval', array_column(Repo::all('SELECT role_id FROM sys_masterdata_catalog_roles WHERE catalog_id = ? AND deleted_at IS NULL', [$c['id']]), 'role_id')),
        ]);
    }

    private function catalogFromPost(): ?array
    {
        $c = $this->request->isPost() ? Repo::find('sys_masterdata_catalogs', (int) $this->request->getPost('catalog_id', 'int', 0)) : null;
        return $c && Svc::canEdit((int) $c['id']) ? $c : null;
    }

    public function attrSaveAction()
    {
        if (!$c = $this->catalogFromPost()) {
            return $this->notFound();
        }
        $code = strtolower((string) $this->post('code', ''));
        $data = [
            'label' => mb_substr((string) $this->post('label', ''), 0, 100),
            'data_type' => in_array($this->post('data_type'), ['text', 'number', 'bool', 'date'], true) ? $this->post('data_type') : 'text',
            'is_required' => $this->request->getPost('is_required') ? 1 : 0,
            'is_unique' => $this->request->getPost('is_unique') ? 1 : 0,
            'sort_order' => (int) $this->request->getPost('sort_order', 'int', 0),
        ];
        // trung ma voi thuoc tinh da xoa thi khoi phuc lai (ma la khoa trong JSON cua muc)
        $row = Repo::one('SELECT * FROM sys_masterdata_attrs WHERE catalog_id = ? AND code = ?', [$c['id'], $code]);
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $code) || $data['label'] === '') {
            $this->flash('danger', t('msg.invalid_value'));
        } else {
            Logger::operation($row ? 'update' : 'create', 'sys_masterdata attribute ' . $c['code'] . '.' . $code);
            if ($row) {
                if ($row['deleted_at'] !== null) {
                    Repo::restore('sys_masterdata_attrs', (int) $row['id']);
                }
                Repo::update('sys_masterdata_attrs', (int) $row['id'], $data);
            } else {
                Repo::insert('sys_masterdata_attrs', ['catalog_id' => $c['id'], 'code' => $code] + $data);
            }
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_masterdata/catalogs/config/' . $c['id']);
    }

    public function attrDeleteAction()
    {
        $c = $this->catalogFromPost();
        $a = $c ? Repo::one('SELECT * FROM sys_masterdata_attrs WHERE id = ? AND catalog_id = ? AND deleted_at IS NULL', [(int) $this->request->getPost('id', 'int', 0), $c['id']]) : null;
        if (!$a) {
            return $this->notFound();
        }
        Logger::operation('delete', 'sys_masterdata attribute ' . $c['code'] . '.' . $a['code']);
        Repo::softDelete('sys_masterdata_attrs', (int) $a['id']);
        $this->flash('success', t('msg.deleted'));
        return $this->redirect('sys_masterdata/catalogs/config/' . $c['id']);
    }

    public function rolesSaveAction()
    {
        if (!$c = $this->catalogFromPost()) {
            return $this->notFound();
        }
        $valid = array_column(Repo::all('SELECT id FROM sys_acl_roles WHERE deleted_at IS NULL'), 'id', 'id');
        $want = array_values(array_filter(array_map('intval', (array) $this->request->getPost('roles')), fn($r) => isset($valid[$r])));
        // khong cho tu loai minh: nguoi khong phai super phai con it nhat mot vai tro trong danh sach
        if ($want && !di('acl')->isSuper() && !array_intersect($want, \App\Core\Report\Report::userRoleIds((int) di('auth')->id()))) {
            $this->flash('danger', t('mdm.err.catalog_role'));
            return $this->redirect('sys_masterdata/catalogs/config/' . $c['id']);
        }
        Logger::operation('update', 'sys_masterdata catalog roles ' . $c['code']);
        Repo::tx(function () use ($c, $want) {
            $have = [];
            foreach (Repo::all('SELECT * FROM sys_masterdata_catalog_roles WHERE catalog_id = ?', [$c['id']]) as $r) {
                $have[(int) $r['role_id']] = $r;
                $keep = in_array((int) $r['role_id'], $want, true);
                if ($keep && $r['deleted_at'] !== null) {
                    Repo::restore('sys_masterdata_catalog_roles', (int) $r['id']);
                } elseif (!$keep && $r['deleted_at'] === null) {
                    Repo::softDelete('sys_masterdata_catalog_roles', (int) $r['id']);
                }
            }
            foreach (array_diff($want, array_keys($have)) as $roleId) {
                Repo::insert('sys_masterdata_catalog_roles', ['catalog_id' => $c['id'], 'role_id' => $roleId]);
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_masterdata/catalogs/config/' . $c['id']);
    }
}
