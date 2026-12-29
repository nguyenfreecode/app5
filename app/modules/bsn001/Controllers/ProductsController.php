<?php
declare(strict_types=1);

namespace App\Modules\Bsn001\Controllers;

use App\Core\Approval;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Workflow;
use App\Modules\Bsn001\Svc;

/** San pham: nhap, gui duyet (tuy cau hinh don vi: khong duyet / phe duyet sys_approval / quy trinh sys_workflow), theo doi, gui lai, thu hoi. */
class ProductsController extends BaseController
{
    protected string $permFunc = 'products';
    protected array $actionPerm = ['save' => 'view', 'submit' => 'edit', 'resubmit' => 'edit', 'recall' => 'edit', 'restore' => 'delete'];
    private const EDITABLE = ['draft', 'rejected', 'revision', 'cancelled'];

    public function indexAction()
    {
        [$sw, $sb] = di('acl')->scopeSql('bsn001.products.view', 't.node_id');
        $where = [$sw, $trash = (string) $this->request->getQuery('trash', 'string', '') === '1' ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = $sb;
        $st = (string) $this->request->getQuery('status', 'string', '');
        if (in_array($st, ['draft', 'pending', 'approved', 'rejected', 'revision', 'cancelled'], true)) {
            $where[] = 't.status = ?';
            $bind[] = $st;
        }
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(t.code LIKE ? OR t.name LIKE ? OR t.category LIKE ?)';
            array_push($bind, ...array_fill(0, 3, '%' . Repo::likeEscape($q) . '%'));
        }
        $pg = Repo::page('t.*, n.code AS node_code, n.name AS node_name', 'bsn001products t JOIN sys_org_nodes n ON n.id = t.node_id', $where, $bind, 't.id DESC', $this->page());
        $this->render('bsn001/products/index', ['title' => t('menu.bsn_products'), 'pg' => $pg, 'q' => $q, 'st' => $st, 'trash' => $trash]);
    }

    private function load($id, string $perm = 'view', bool $withDeleted = false): ?array
    {
        $p = Repo::find('bsn001products', (int) $id, $withDeleted);
        return $p && di('acl')->canNode('bsn001.products.' . $perm, (int) $p['node_id']) ? $p : null;
    }

    private function nodes(string $perm): array
    {
        [$sw, $sb] = di('acl')->scopeSql('bsn001.products.' . $perm, 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return $nodes;
    }

    public function viewAction($id = null)
    {
        $p = $this->load($id, 'view', true);
        if (!$p) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('bsn001/products');
        }
        $node = Repo::one('SELECT code, name FROM sys_org_nodes WHERE id = ?', [$p['node_id']]);
        [$need, $src] = Svc::requireApproval((int) $p['node_id']);
        $srcNode = $src ? Repo::one('SELECT code, name FROM sys_org_nodes WHERE id = ?', [$src]) : null;
        $uid = (int) di('auth')->id();
        $req = Svc::request((int) $p['id']);
        $this->render('bsn001/products/view', [
            'title' => $p['code'] . ' · ' . $p['name'], 'p' => $p, 'node' => $node, 'need' => $need, 'srcNode' => $srcNode, 'mode' => Svc::modeFor((int) $p['node_id']),
            'req' => $req, 'inst' => Svc::instance((int) $p['id']), 'deleted' => $p['deleted_at'] !== null,
            'canEdit' => !$p['deleted_at'] && in_array($p['status'], self::EDITABLE, true) && di('acl')->canNode('bsn001.products.edit', (int) $p['node_id']),
            'canSubmit' => !$p['deleted_at'] && in_array($p['status'], ['draft', 'rejected', 'cancelled'], true) && di('acl')->canNode('bsn001.products.edit', (int) $p['node_id']),
            'canResubmit' => !$p['deleted_at'] && $p['status'] === 'revision' && $req && di('acl')->canNode('bsn001.products.edit', (int) $p['node_id']),
            'canRecall' => !$p['deleted_at'] && in_array($p['status'], ['pending', 'revision'], true) && di('acl')->canNode('bsn001.products.edit', (int) $p['node_id']),
            'canDelete' => !$p['deleted_at'] && $p['status'] !== 'pending' && di('acl')->canNode('bsn001.products.delete', (int) $p['node_id']),
        ]);
    }

    public function createAction()
    {
        $this->form([]);
    }

    public function editAction($id = null)
    {
        $p = $this->load($id, 'edit');
        if (!$p || !in_array($p['status'], self::EDITABLE, true)) {
            $this->flash('danger', t('bp.err.locked'));
            return $this->redirect('bsn001/products');
        }
        $this->form($p);
    }

    private function form(array $p, ?string $error = null): void
    {
        $nodes = $this->nodes($p ? 'edit' : 'add');
        $this->render('bsn001/products/form', ['title' => $p && !empty($p['id']) ? t('common.edit') . ' · ' . $p['code'] : t('common.add'), 'p' => $p, 'nodes' => $nodes, 'error' => $error]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('bsn001/products');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? $this->load($id, 'edit') : null;
        $d = [
            'code' => strtoupper(trim((string) $this->post('code'))), 'name' => trim((string) $this->post('name')),
            'category' => trim((string) $this->post('category')) ?: null, 'unit' => trim((string) $this->post('unit')) ?: null,
            'price' => (string) $this->post('price', '0'), 'node_id' => (int) $this->request->getPost('node_id', 'int', 0),
            'description' => trim((string) $this->post('description')) ?: null,
        ];
        $err = null;
        if ($id && (!$old || !in_array($old['status'], self::EDITABLE, true))) {
            $err = t('bp.err.locked');
        } elseif (!preg_match('/^[A-Z0-9._-]{1,40}$/', $d['code']) || $d['name'] === '' || !is_numeric($d['price']) || (float) $d['price'] < 0) {
            $err = t('msg.invalid_value');
        } elseif (!di('acl')->canNode('bsn001.products.' . ($id ? 'edit' : 'add'), $d['node_id'])) {
            $err = t('msg.forbidden');
        } elseif (Repo::val('SELECT id FROM bsn001products WHERE code = ? AND id <> ?', [$d['code'], $id])) {
            $err = t('msg.duplicate');
        }
        if ($err) {
            return $this->form($d + ['id' => $id, 'status' => $old['status'] ?? 'draft'], $err);
        }
        if ($id) {
            Repo::update('bsn001products', $id, $d);
        } else {
            $id = Repo::insert('bsn001products', $d + ['status' => 'draft']);
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('bsn001/products/view/' . $id);
    }

    private function run(string $perm, callable $fn): void
    {
        $p = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int', 0), $perm) : null;
        if (!$p) {
            $this->flash('danger', t('msg.not_found'));
            return;
        }
        try {
            $fn($p, (int) di('auth')->id());
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('bsn001/products/view/' . $p['id']);
            return;
        }
        $this->redirect('bsn001/products/view/' . $p['id']);
    }

    public function submitAction()
    {
        $this->run('edit', function (array $p, int $uid) {
            if (!in_array($p['status'], ['draft', 'rejected', 'cancelled'], true)) {
                throw new \RuntimeException(t('bp.err.locked'));
            }
            Logger::operation('update', 'bsn001 submit ' . $p['code']);
            $mode = Svc::submit($p, $uid);
            $this->flash('success', t('bp.submitted.' . $mode));
        });
    }

    public function resubmitAction()
    {
        $this->run('edit', function (array $p, int $uid) {
            $req = Svc::request((int) $p['id']);
            if ($p['status'] !== 'revision' || !$req) {
                throw new \RuntimeException(t('bp.err.locked'));
            }
            Logger::operation('update', 'bsn001 resubmit ' . $p['code']);
            Repo::tx(function () use ($p, $req, $uid) {
                Approval::resubmit((int) $req['id'], ['title' => $p['code'] . ' - ' . $p['name'], 'amount' => $p['price'], 'comment' => (string) $this->post('comment', '')], $uid, can('sys_approval.requests.edit'));
                Repo::update('bsn001products', (int) $p['id'], ['status' => 'pending', 'finished_at' => null]);
            });
            $this->flash('success', t('bp.resubmitted'));
        });
    }

    public function recallAction()
    {
        $this->run('edit', function (array $p, int $uid) {
            if (!in_array($p['status'], ['pending', 'revision'], true)) {
                throw new \RuntimeException(t('bp.err.locked'));
            }
            Logger::operation('update', 'bsn001 recall ' . $p['code']);
            $inst = Svc::instance((int) $p['id']);
            $req = Svc::request((int) $p['id']);
            if ($p['approval_mode'] === 'workflow' && $inst && in_array($inst['status'], ['running', 'revision'], true)) {
                Workflow::cancel((int) $inst['id'], $uid, 'recall');
            } elseif ($req && in_array($req['status'], ['pending', 'revision'], true)) {
                Approval::cancel((int) $req['id'], $uid, can('sys_approval.requests.delete'));
            }
            if (Repo::val('SELECT status FROM bsn001products WHERE id = ?', [$p['id']]) !== 'cancelled') {
                Repo::update('bsn001products', (int) $p['id'], ['status' => 'cancelled', 'finished_at' => Repo::now()]);
            }
            $this->flash('success', t('bp.recalled'));
        });
    }

    public function deleteAction()
    {
        $this->run('delete', function (array $p, int $uid) {
            if ($p['status'] === 'pending') {
                throw new \RuntimeException(t('bp.err.locked'));
            }
            Repo::softDelete('bsn001products', (int) $p['id']);
            $this->flash('success', t('msg.deleted'));
        });
    }

    public function restoreAction()
    {
        $p = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int', 0), 'delete', true) : null;
        if ($p && $p['deleted_at']) {
            Repo::restore('bsn001products', (int) $p['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('bsn001/products');
    }
}
