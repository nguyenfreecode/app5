<?php
declare(strict_types=1);

namespace App\Modules\Com006\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Han muc su dung AI theo vai tro (mac dinh + tung vai tro): so luot/ngay, token/thang, chi phi/thang. 0 = khong gioi han. */
class QuotasController extends BaseController
{
    protected string $permFunc = 'quotas';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'view'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $rows = Repo::all('SELECT q.*, r.name AS role_name FROM com006quotas q LEFT JOIN sys_acl_roles r ON r.id = q.role_id WHERE q.deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY q.role_id IS NOT NULL, r.name');
        $this->render('com006/quotas/index', ['title' => t('menu.ai_quotas'), 'rows' => $rows, 'trash' => $trash, 'canAdd' => can('com006.quotas.add'), 'canEdit' => can('com006.quotas.edit'), 'canDel' => can('com006.quotas.delete')]);
    }

    private function form(array $r)
    {
        $this->render('com006/quotas/form', ['title' => t('menu.ai_quotas'), 'r' => $r, 'roles' => Repo::all("SELECT id, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name")]);
    }

    public function createAction()
    {
        return $this->form(['id' => 0, 'role_id' => null, 'max_requests_day' => 100, 'max_tokens_month' => 0, 'max_cost_month' => 0]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('com006quotas', (int) $id);
        return $r ? $this->form($r) : $this->redirect('com006/quotas');
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('com006/quotas');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('com006quotas', $id) : null;
        if (($id && !$old) || ($old ? !can('com006.quotas.edit') : !can('com006.quotas.add'))) {
            return $this->redirect('com006/quotas');
        }
        $role = (int) $this->request->getPost('role_id', 'int', 0);
        if ($role > 0 && !Repo::val('SELECT COUNT(*) FROM sys_acl_roles WHERE id = ? AND deleted_at IS NULL', [$role])) {
            $role = 0;
        }
        if (Repo::val('SELECT COUNT(*) FROM com006quotas WHERE deleted_at IS NULL AND ' . ($role ? 'role_id = ?' : 'role_id IS NULL') . ' AND id <> ?', $role ? [$role, $id] : [$id])) {
            $this->flash('danger', t('ai.err.dup'));
            return $this->redirect($old ? 'com006/quotas/edit/' . $id : 'com006/quotas/create');
        }
        $d = ['role_id' => $role ?: null, 'max_requests_day' => max(0, min(1000000, (int) $this->post('max_requests_day', 0))), 'max_tokens_month' => max(0, (int) $this->post('max_tokens_month', 0)), 'max_cost_month' => max(0, (float) $this->post('max_cost_month', 0))];
        Logger::operation($old ? 'update' : 'create', 'com006quotas' . ($old ? '#' . $id : ''));
        $old ? Repo::update('com006quotas', $id, $d) : Repo::insert('com006quotas', $d);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com006/quotas');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('com006quotas', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r) {
            Logger::operation('delete', 'com006quotas#' . $r['id']);
            Repo::softDelete('com006quotas', (int) $r['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('com006/quotas');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('com006quotas', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null) {
            Logger::operation('restore', 'com006quotas#' . $r['id']);
            Repo::restore('com006quotas', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com006/quotas?trash=1');
    }
}
