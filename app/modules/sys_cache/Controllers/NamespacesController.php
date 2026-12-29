<?php
declare(strict_types=1);

namespace App\Modules\Sys_cache\Controllers;

use App\Core\BaseController;
use App\Core\Cache\Cache;
use App\Core\Logger;
use App\Core\Repo;

/** Chinh sach tung khong gian cache: thoi gian luu (TTL), bat/tat, gioi han so muc. */
class NamespacesController extends BaseController
{
    protected string $permFunc = 'namespaces';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'view'];

    public function indexAction()
    {
        Cache::ensureNamespaces();
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $rows = Repo::all('SELECT * FROM sys_cache_namespaces WHERE deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY builtin DESC, code');
        $this->render('sys_cache/namespaces/index', ['title' => t('menu.cache_namespaces'), 'rows' => $rows, 'trash' => $trash, 'reg' => Cache::registry(),
            'canAdd' => can('sys_cache.namespaces.add'), 'canEdit' => can('sys_cache.namespaces.edit'), 'canDel' => can('sys_cache.namespaces.delete')]);
    }

    public function createAction()
    {
        $this->render('sys_cache/namespaces/form', ['title' => t('cache.ns_new'), 'r' => ['id' => 0, 'code' => '', 'name' => '', 'ttl_seconds' => (int) Cache::setting('default_ttl', '300'), 'enabled' => 1, 'max_entries' => 0, 'note' => '', 'builtin' => 0]]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys_cache_namespaces', (int) $id);
        if (!$r) {
            return $this->redirect('sys_cache/namespaces');
        }
        $this->render('sys_cache/namespaces/form', ['title' => $r['code'], 'r' => $r]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_cache/namespaces');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys_cache_namespaces', $id) : null;
        if ($id && !$old) {
            return $this->redirect('sys_cache/namespaces');
        }
        if ($old ? !can('sys_cache.namespaces.edit') : !can('sys_cache.namespaces.add')) {
            return $this->redirect('sys_cache/namespaces');
        }
        $d = [
            'ttl_seconds' => max(0, min(31536000, (int) $this->post('ttl_seconds', 0))),
            'enabled' => $this->request->getPost('enabled') ? 1 : 0,
            'max_entries' => max(0, min(10000000, (int) $this->post('max_entries', 0))),
            'name' => mb_substr((string) $this->post('name', ''), 0, 100) ?: null,
            'note' => mb_substr((string) $this->post('note', ''), 0, 300) ?: null,
        ];
        if (!$old) {
            $code = strtolower((string) $this->post('code', ''));
            if (!Cache::validNs($code)) {
                $this->flash('danger', t('cache.err.code'));
                return $this->redirect('sys_cache/namespaces/create');
            }
            if (Repo::val('SELECT COUNT(*) FROM sys_cache_namespaces WHERE code = ?', [$code])) {
                $this->flash('danger', t('cache.err.dup'));
                return $this->redirect('sys_cache/namespaces/create');
            }
            Logger::operation('create', 'sys_cache_namespaces ' . $code);
            Repo::insert('sys_cache_namespaces', $d + ['code' => $code, 'builtin' => 0]);
        } else {
            Logger::operation('update', 'sys_cache_namespaces#' . $id);
            Repo::update('sys_cache_namespaces', $id, $d);
        }
        Cache::rebuildPolicy();
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_cache/namespaces');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_cache_namespaces', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && !$r['builtin'] && !isset(Cache::registry()[$r['code']])) {
            Logger::operation('delete', 'sys_cache_namespaces#' . $r['id']);
            Cache::flush($r['code'], 'manual', Repo::uid(), false);
            Repo::softDelete('sys_cache_namespaces', (int) $r['id']);
            Cache::rebuildPolicy();
            $this->flash('success', t('msg.deleted'));
        } elseif ($r) {
            $this->flash('danger', t('cache.err.builtin'));
        }
        return $this->redirect('sys_cache/namespaces');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_cache_namespaces', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null) {
            Logger::operation('restore', 'sys_cache_namespaces#' . $r['id']);
            Repo::restore('sys_cache_namespaces', (int) $r['id']);
            Cache::rebuildPolicy();
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys_cache/namespaces?trash=1');
    }
}
