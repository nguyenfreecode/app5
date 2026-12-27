<?php
declare(strict_types=1);

namespace App\Modules\Sys017\Controllers;

use App\Core\BaseController;
use App\Core\Cache\Cache;
use App\Core\Logger;
use App\Core\Repo;

/** Quy tac tu dong: dinh ky xoa / don het han / nap truoc cache (do cron thuc hien). */
class RulesController extends BaseController
{
    protected string $permFunc = 'rules';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'view', 'run' => 'edit'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $rows = Repo::all('SELECT * FROM sys017rules WHERE deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY id');
        $this->render('sys017/rules/index', ['title' => t('menu.cache_rules'), 'rows' => $rows, 'trash' => $trash,
            'canAdd' => can('sys017.rules.add'), 'canEdit' => can('sys017.rules.edit'), 'canDel' => can('sys017.rules.delete')]);
    }

    private function nsList(): array
    {
        return array_column(Repo::all('SELECT code FROM sys017namespaces WHERE deleted_at IS NULL ORDER BY code'), 'code');
    }

    public function createAction()
    {
        $this->render('sys017/rules/form', ['title' => t('cache.rule_new'), 'r' => ['id' => 0, 'name' => '', 'namespace_code' => '*', 'action' => 'sweep', 'every_minutes' => 60, 'enabled' => 1], 'nsList' => $this->nsList()]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys017rules', (int) $id);
        if (!$r) {
            return $this->redirect('sys017/rules');
        }
        $this->render('sys017/rules/form', ['title' => $r['name'], 'r' => $r, 'nsList' => $this->nsList()]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys017/rules');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys017rules', $id) : null;
        if (($id && !$old) || ($old ? !can('sys017.rules.edit') : !can('sys017.rules.add'))) {
            return $this->redirect('sys017/rules');
        }
        $ns = (string) $this->post('namespace_code', '*');
        $act = (string) $this->post('action', 'sweep');
        $name = mb_substr((string) $this->post('name', ''), 0, 100);
        if ($name === '' || !in_array($act, ['clear', 'sweep', 'warm'], true) || ($ns !== '*' && !in_array($ns, $this->nsList(), true))) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($old ? 'sys017/rules/edit/' . $id : 'sys017/rules/create');
        }
        $d = ['name' => $name, 'namespace_code' => $ns, 'action' => $act, 'every_minutes' => max(1, min(525600, (int) $this->post('every_minutes', 60))), 'enabled' => $this->request->getPost('enabled') ? 1 : 0];
        Logger::operation($old ? 'update' : 'create', 'sys017rules' . ($old ? '#' . $id : ''));
        $old ? Repo::update('sys017rules', $id, $d) : Repo::insert('sys017rules', $d);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys017/rules');
    }

    public function runAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys017rules', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r) {
            Logger::operation('update', 'sys017rules#' . $r['id'] . ' run');
            $this->flash('success', t('cache.rule_ran', ['r' => Cache::runRule($r, 'manual', Repo::uid())]));
        }
        return $this->redirect('sys017/rules');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys017rules', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r) {
            Logger::operation('delete', 'sys017rules#' . $r['id']);
            Repo::softDelete('sys017rules', (int) $r['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys017/rules');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys017rules', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null) {
            Logger::operation('restore', 'sys017rules#' . $r['id']);
            Repo::restore('sys017rules', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys017/rules?trash=1');
    }
}
