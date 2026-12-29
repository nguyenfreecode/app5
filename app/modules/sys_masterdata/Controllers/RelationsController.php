<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_masterdata\Svc;

/** Loai quan he giua hai danh muc va cac cap muc. */
class RelationsController extends BaseController
{
    protected string $permFunc = 'relations';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['add' => 'add', 'type-save' => 'add', 'type-delete' => 'delete'];
    protected array $postOnly = ['add', 'type-save', 'type-delete'];

    public function indexAction()
    {
        $types = Repo::all(
            'SELECT r.*, f.code AS from_code, f.name AS from_name, t.code AS to_code, t.name AS to_name,
                    (SELECT COUNT(*) FROM sys_masterdata_relations x WHERE x.reltype_id = r.id AND x.deleted_at IS NULL) AS n
               FROM sys_masterdata_reltypes r JOIN sys_masterdata_catalogs f ON f.id = r.from_catalog_id JOIN sys_masterdata_catalogs t ON t.id = r.to_catalog_id
              WHERE r.deleted_at IS NULL ORDER BY r.code');
        $typeId = (int) $this->request->getQuery('type', 'int', 0);
        $type = null;
        foreach ($types as $t) {
            if ((int) $t['id'] === $typeId) {
                $type = $t;
            }
        }
        $vars = ['title' => t('menu.sys_masterdata_relations'), 'types' => $types, 'type' => $type, 'catalogs' => Svc::catalogs()];
        if ($type) {
            $where = ['x.reltype_id = ?', 'x.deleted_at IS NULL'];
            $bind = [$typeId];
            if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
                $where[] = '(a.code LIKE ? OR a.name LIKE ? OR b.code LIKE ? OR b.name LIKE ?)';
                array_push($bind, ...array_fill(0, 4, '%' . Repo::likeEscape($q) . '%'));
            }
            $vars += [
                'q' => $q,
                'pg' => Repo::page('x.id, a.code AS from_code, a.name AS from_name, b.code AS to_code, b.name AS to_name',
                    'sys_masterdata_relations x JOIN sys_masterdata_items a ON a.id = x.from_item_id JOIN sys_masterdata_items b ON b.id = x.to_item_id', $where, $bind, 'a.code, b.code', $this->page()),
                'fromItems' => Svc::itemOptions((int) $type['from_catalog_id']), 'toItems' => Svc::itemOptions((int) $type['to_catalog_id']),
                'canEdit' => Svc::canEdit((int) $type['from_catalog_id']),
            ];
        }
        $this->render('sys_masterdata/relations/index', $vars);
    }

    public function typeSaveAction()
    {
        $code = strtoupper((string) $this->post('code', ''));
        $name = mb_substr((string) $this->post('name', ''), 0, 150);
        $card = (string) $this->post('cardinality', 'n-1');
        $from = Svc::catalogById((int) $this->request->getPost('from_catalog_id', 'int', 0));
        $to = Svc::catalogById((int) $this->request->getPost('to_catalog_id', 'int', 0));
        if (!$this->request->isPost() || !preg_match('/^[A-Z][A-Z0-9_]{1,39}$/', $code) || $name === '' || !$from || !$to || !in_array($card, Svc::CARDS, true)) {
            $this->flash('danger', t('msg.invalid_value'));
        } elseif (Repo::val('SELECT id FROM sys_masterdata_reltypes WHERE code = ?', [$code])) {
            $this->flash('danger', t('msg.duplicate'));
        } else {
            Logger::operation('create', 'sys_masterdata relation type ' . $code);
            Repo::insert('sys_masterdata_reltypes', ['code' => $code, 'name' => $name, 'from_catalog_id' => $from['id'], 'to_catalog_id' => $to['id'], 'cardinality' => $card]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_masterdata/relations');
    }

    public function typeDeleteAction()
    {
        $type = $this->request->isPost() ? Repo::find('sys_masterdata_reltypes', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$type) {
            $this->flash('danger', t('msg.not_found'));
        } elseif (Repo::val('SELECT COUNT(*) FROM sys_masterdata_relations WHERE reltype_id = ? AND deleted_at IS NULL', [$type['id']])) {
            $this->flash('danger', t('mdm.err.has_relations'));
        } else {
            Logger::operation('delete', 'sys_masterdata relation type ' . $type['code']);
            Repo::softDelete('sys_masterdata_reltypes', (int) $type['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_masterdata/relations');
    }

    private function change(string $op, callable $fn, string $okKey)
    {
        $typeId = (int) $this->request->getPost('type_id', 'int', 0);
        if ($this->request->isPost()) {
            try {
                Logger::operation($op, 'sys_masterdata relation #' . $typeId);
                $fn($typeId);
                $this->flash('success', t($okKey));
            } catch (\RuntimeException $e) {
                $this->flash('danger', $e->getMessage());
            }
        }
        return $this->redirect('sys_masterdata/relations?type=' . $typeId);
    }

    public function addAction()
    {
        return $this->change('create', fn(int $typeId) => Svc::addRelation($typeId, (int) $this->request->getPost('from_item_id', 'int', 0), (int) $this->request->getPost('to_item_id', 'int', 0)), 'msg.saved');
    }

    public function deleteAction()
    {
        return $this->change('delete', fn(int $typeId) => Svc::removeRelation((int) $this->request->getPost('id', 'int', 0)), 'msg.deleted');
    }
}
