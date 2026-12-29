<?php
declare(strict_types=1);

namespace App\Modules\Sys_api\Controllers;

use App\Core\Api\Gateway;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Net;
use App\Core\Repo;

/** Cap phat va quan ly API key. Khoa day du chi hien thi mot lan luc tao; CSDL chi luu bam SHA-256. */
class KeysController extends BaseController
{
    protected string $permFunc = 'keys';
    protected array $actionPerm = ['save' => 'view', 'regen' => 'edit', 'revoke' => 'edit'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $pg = Repo::page('k.*, u.username', 'sys_api_keys k LEFT JOIN sys_user_users u ON u.id = k.user_id', [$trash ? 'k.deleted_at IS NOT NULL' : 'k.deleted_at IS NULL'], [], 'k.id DESC', $this->page());
        $today = date('Y-m-d 00:00:00');
        foreach ($pg['rows'] as &$r) {
            $r['today'] = (int) Repo::val('SELECT COUNT(*) FROM sys_api_logs WHERE key_id = ? AND created_at >= ?', [$r['id'], $today]);
        }
        $newKey = di('session')->get('new_api_key');
        di('session')->remove('new_api_key');
        $this->render('sys_api/keys/index', ['title' => t('menu.api_keys'), 'pg' => $pg, 'trash' => $trash, 'newKey' => $newKey, 'canAdd' => can('sys_api.keys.add'), 'canEdit' => can('sys_api.keys.edit'), 'canDel' => can('sys_api.keys.delete')]);
    }

    /** Key chay voi quyen cua user_id: chi nguoi quan ly duoc tai khoan do moi duoc dung toi key. */
    private function owns(array $key): bool
    {
        if (di('acl')->canManageUser((int) $key['user_id'])) {
            return true;
        }
        $this->flash('danger', t('msg.forbidden'));
        return false;
    }

    private function form(array $r, string $title)
    {
        $this->render('sys_api/keys/form', ['title' => $title, 'r' => $r,
            'users' => array_values(array_filter(Repo::all("SELECT id, username FROM sys_user_users WHERE deleted_at IS NULL AND status = 'active' ORDER BY username"),
                fn(array $u) => di('acl')->canManageUser((int) $u['id']))),
            'apis' => Repo::all('SELECT id, code, version, name FROM sys_api_apis WHERE deleted_at IS NULL ORDER BY code, version'),
            'sel' => array_filter(array_map('intval', explode(',', (string) ($r['api_ids'] ?? ''))))]);
    }

    public function createAction()
    {
        $this->form(['id' => 0, 'name' => '', 'user_id' => 0, 'rate_per_min' => (int) Gateway::setting('default_rate', '60'), 'quota_per_day' => (int) Gateway::setting('default_quota', '10000'), 'ip_allow' => '', 'expires_at' => '', 'enabled' => 1, 'api_ids' => ''], t('api.key_new'));
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys_api_keys', (int) $id);
        return $r && $this->owns($r) ? $this->form($r, $r['name']) : $this->redirect('sys_api/keys');
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_api/keys');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys_api_keys', $id) : null;
        if (($id && !$old) || ($old ? !can('sys_api.keys.edit') : !can('sys_api.keys.add'))) {
            return $this->redirect('sys_api/keys');
        }
        if ($old && !$this->owns($old)) {
            return $this->redirect('sys_api/keys');
        }
        $back = $old ? 'sys_api/keys/edit/' . $id : 'sys_api/keys/create';
        $name = mb_substr((string) $this->post('name', ''), 0, 100);
        $uid = (int) $this->request->getPost('user_id', 'int', 0);
        $ip = trim((string) $this->post('ip_allow', ''));
        $exp = trim((string) $this->post('expires_at', ''));
        if ($uid && !di('acl')->canManageUser($uid)) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect($back);
        }
        if ($name === '' || !Repo::val("SELECT id FROM sys_user_users WHERE id = ? AND deleted_at IS NULL AND status = 'active'", [$uid])) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($back);
        }
        foreach (preg_split('/[\s,;]+/', $ip, -1, PREG_SPLIT_NO_EMPTY) as $c) {
            if (!Net::validCidr($c)) {
                $this->flash('danger', t('api.err.ip') . ': ' . $c);
                return $this->redirect($back);
            }
        }
        if ($exp !== '' && !strtotime($exp)) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($back);
        }
        $valid = array_column(Repo::all('SELECT id FROM sys_api_apis WHERE deleted_at IS NULL'), 'id');
        $ids = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('api_ids', null, [])), array_map('intval', $valid)));
        $d = ['name' => $name, 'user_id' => $uid, 'api_ids' => $ids ? implode(',', $ids) : null, 'rate_per_min' => max(0, min(100000, (int) $this->request->getPost('rate_per_min', 'int', 60))),
            'quota_per_day' => max(0, min(100000000, (int) $this->request->getPost('quota_per_day', 'int', 0))), 'ip_allow' => $ip ?: null, 'expires_at' => $exp !== '' ? date('Y-m-d H:i:s', strtotime($exp)) : null, 'enabled' => $this->request->getPost('enabled') ? 1 : 0];
        Logger::operation($old ? 'update' : 'create', 'sys_api_keys ' . $name);
        if ($old) {
            Repo::update('sys_api_keys', $id, $d);
            $this->flash('success', t('msg.saved'));
        } else {
            [$key, $prefix, $hash] = Gateway::newKey();
            Repo::insert('sys_api_keys', $d + ['key_prefix' => $prefix, 'key_hash' => $hash]);
            di('session')->set('new_api_key', $key);
        }
        return $this->redirect('sys_api/keys');
    }

    public function regenAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_api_keys', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && $this->owns($r)) {
            [$key, $prefix, $hash] = Gateway::newKey();
            Logger::operation('update', 'sys_api_keys#' . $r['id'] . ' regenerate');
            Repo::update('sys_api_keys', (int) $r['id'], ['key_prefix' => $prefix, 'key_hash' => $hash]);
            Repo::exec('UPDATE sys_api_tokens SET revoked_at = ? WHERE key_id = ? AND revoked_at IS NULL', [date('Y-m-d H:i:s'), $r['id']]);
            di('session')->set('new_api_key', $key);
        }
        return $this->redirect('sys_api/keys');
    }

    public function revokeAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_api_keys', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && $this->owns($r)) {
            Logger::operation('update', 'sys_api_keys#' . $r['id'] . ' toggle');
            Repo::update('sys_api_keys', (int) $r['id'], ['enabled' => (int) $r['enabled'] ? 0 : 1]);
            if ((int) $r['enabled']) {
                Repo::exec('UPDATE sys_api_tokens SET revoked_at = ? WHERE key_id = ? AND revoked_at IS NULL', [date('Y-m-d H:i:s'), $r['id']]);
            }
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_api/keys');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_api_keys', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && $this->owns($r)) {
            Logger::operation('delete', 'sys_api_keys#' . $r['id']);
            Repo::softDelete('sys_api_keys', (int) $r['id']);
            Repo::exec('UPDATE sys_api_tokens SET revoked_at = ? WHERE key_id = ? AND revoked_at IS NULL', [date('Y-m-d H:i:s'), $r['id']]);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_api/keys');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_api_keys', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null && $this->owns($r)) {
            Logger::operation('restore', 'sys_api_keys#' . $r['id']);
            Repo::restore('sys_api_keys', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys_api/keys?trash=1');
    }
}
