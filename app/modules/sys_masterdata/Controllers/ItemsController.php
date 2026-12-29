<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_masterdata\DuplicateWarning;
use App\Modules\Sys_masterdata\Svc;

/** Muc danh muc: danh sach (cay / phan trang), them, sua, xoa mem, khoi phuc. */
class ItemsController extends BaseController
{
    protected string $permFunc = 'items';
    protected bool $globalWrite = true;
    private const TREE_MAX = 2000;

    public function indexAction()
    {
        $catalogs = Svc::catalogs();
        $catalog = Svc::catalog((string) $this->request->getQuery('catalog', 'string', '')) ?? ($catalogs[0] ?? null);
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $st = (string) $this->request->getQuery('status', 'string', '');
        $where = ['t.catalog_id = ?', $trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = [(int) ($catalog['id'] ?? 0)];
        if (in_array($st, ['active', 'inactive'], true)) {
            $where[] = 't.status = ?';
            $bind[] = $st;
        }
        if ($q !== '') {
            $where[] = '(t.code LIKE ? OR t.name LIKE ? OR EXISTS (SELECT 1 FROM sys_masterdata_item_names n WHERE n.item_id = t.id AND n.deleted_at IS NULL AND n.name LIKE ?))';
            array_push($bind, ...array_fill(0, 3, '%' . Repo::likeEscape($q) . '%'));
        }
        $select = 't.*, p.name AS parent_name';
        $from = 'sys_masterdata_items t LEFT JOIN sys_masterdata_items p ON p.id = t.parent_id';
        $tree = $catalog && (int) $catalog['is_tree'] && !$trash && $q === '' && $st === '';
        if ($tree) {
            $rows = Svc::tree(Repo::all("SELECT $select FROM $from WHERE " . implode(' AND ', $where) . ' ORDER BY t.sort_order, t.code LIMIT ' . self::TREE_MAX, $bind));
            $pg = ['rows' => $rows, 'total' => count($rows), 'page' => 1, 'pages' => 1, 'per' => self::TREE_MAX];
        } else {
            $pg = Repo::page($select, $from, $where, $bind, 't.sort_order, t.code', $this->page());
        }
        $this->render('sys_masterdata/items/index', ['title' => t('menu.sys_masterdata_items'), 'catalogs' => $catalogs, 'catalog' => $catalog, 'pg' => $pg, 'q' => $q, 'st' => $st, 'trash' => $trash,
            'canEdit' => $catalog && Svc::canEdit((int) $catalog['id'])]);
    }

    private function back(string $catalogCode, string $extra = '')
    {
        return $this->redirect('sys_masterdata/items?catalog=' . rawurlencode($catalogCode) . $extra);
    }

    public function createAction()
    {
        $catalog = Svc::catalog((string) $this->request->getQuery('catalog', 'string', ''));
        if (!$catalog || !Svc::canEdit((int) $catalog['id'])) {
            $this->flash('danger', t($catalog ? 'mdm.err.catalog_role' : 'msg.not_found'));
            return $this->redirect('sys_masterdata/items');
        }
        $this->form($catalog, null, [], []);
    }

    public function editAction($id = null)
    {
        $item = Repo::find('sys_masterdata_items', (int) $id);
        $catalog = $item ? Svc::catalogById((int) $item['catalog_id']) : null;
        if (!$catalog) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_masterdata/items');
        }
        $names = array_column(Repo::all('SELECT language_id, name FROM sys_masterdata_item_names WHERE item_id = ? AND deleted_at IS NULL', [$item['id']]), 'name', 'language_id');
        $this->form($catalog, $item, $item + ['attrs' => (array) json_decode((string) $item['attributes'], true)], $names);
    }

    private function form(array $catalog, ?array $item, array $v, array $names, ?string $error = null, bool $warn = false): void
    {
        $id = (int) ($item['id'] ?? 0);
        $this->render('sys_masterdata/items/form', [
            'title' => $catalog['name'] . ' · ' . ($item ? $item['code'] : t('common.add')),
            'catalog' => $catalog, 'item' => $item, 'v' => $v, 'names' => $names, 'error' => $error, 'warn' => $warn,
            'attrs' => Svc::attrs((int) $catalog['id']), 'languages' => di('lang')->languages(),
            'parents' => (int) $catalog['is_tree'] ? Svc::itemOptions((int) $catalog['id'], $id) : [],
            'canEdit' => Svc::canEdit((int) $catalog['id']),
            'mergeTargets' => $item && can('sys_masterdata.quality.edit') ? Svc::itemOptions((int) $catalog['id'], $id) : [],
            'relations' => $id ? Repo::all(
                'SELECT r.name AS type_name, r.id AS type_id, a.code AS from_code, a.name AS from_name, b.code AS to_code, b.name AS to_name
                   FROM sys_masterdata_relations x JOIN sys_masterdata_reltypes r ON r.id = x.reltype_id AND r.deleted_at IS NULL
                   JOIN sys_masterdata_items a ON a.id = x.from_item_id JOIN sys_masterdata_items b ON b.id = x.to_item_id
                  WHERE x.deleted_at IS NULL AND (x.from_item_id = ? OR x.to_item_id = ?) ORDER BY r.code, a.code LIMIT 200', [$id, $id]) : [],
        ]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_masterdata/items');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $item = $id ? Repo::find('sys_masterdata_items', $id) : null;
        $catalog = Svc::catalogById((int) ($item['catalog_id'] ?? $this->request->getPost('catalog_id', 'int', 0)));
        if (!$catalog || ($id && !$item)) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_masterdata/items');
        }
        $in = ['attrs' => (array) $this->request->getPost('attrs')];
        foreach (['code', 'name', 'parent_id', 'short_name', 'description', 'sort_order', 'status'] as $k) {
            $v = $this->post($k, '');
            $in[$k] = is_string($v) ? $v : '';
        }
        $names = array_filter((array) $this->request->getPost('names'), 'is_string');
        try {
            Logger::operation($id ? 'update' : 'create', 'sys_masterdata item ' . $catalog['code'] . ':' . ($item['code'] ?? $in['code']));
            Svc::saveItem((int) $catalog['id'], $in, $names, $id, (bool) $this->request->getPost('confirm_dup'));
        } catch (DuplicateWarning $e) {
            return $this->form($catalog, $item, $in, $names, $e->getMessage(), true);
        } catch (\RuntimeException $e) {
            return $this->form($catalog, $item, $in, $names, $e->getMessage());
        }
        $this->flash('success', t('msg.saved'));
        return $this->back($catalog['code']);
    }

    private function change(string $op, callable $fn, string $okKey, string $extra = '')
    {
        $item = $this->request->isPost() ? Repo::find('sys_masterdata_items', (int) $this->request->getPost('id', 'int', 0), true) : null;
        $catalog = $item ? Svc::catalogById((int) $item['catalog_id']) : null;
        if (!$catalog) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_masterdata/items');
        }
        try {
            Logger::operation($op, 'sys_masterdata item ' . $catalog['code'] . ':' . $item['code']);
            $fn((int) $item['id']);
            $this->flash('success', t($okKey));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->back($catalog['code'], $extra);
    }

    public function deleteAction()
    {
        return $this->change('delete', [Svc::class, 'deleteItem'], 'msg.deleted');
    }

    public function restoreAction()
    {
        return $this->change('restore', [Svc::class, 'restoreItem'], 'msg.restored', '&trash=1');
    }
}
