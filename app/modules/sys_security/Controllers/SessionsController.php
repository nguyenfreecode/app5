<?php
declare(strict_types=1);

namespace App\Modules\Sys_security\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Phien dang nhap dang hoat dong: xem va thu hoi. */
class SessionsController extends BaseController
{
    protected string $permFunc = 'sessions';
    protected array $actionPerm = ['revoke' => 'edit'];

    /** Chi phien cua nguoi dung thuoc don vi trong pham vi quyen. */
    private function scope(): array
    {
        $s = di('acl')->scope('sys_security.sessions.view');
        if ($s === null) {
            return ['1=1', []];
        }
        [$ph, $b] = Repo::in($s);
        return ["EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = s.user_id AND un.node_id IN ($ph))", $b];
    }

    public function indexAction()
    {
        [$sw, $sb] = $this->scope();
        $pg = Repo::page('s.*, u.username, u.full_name', 'sys_user_sessions s JOIN sys_user_users u ON u.id = s.user_id', [$sw, 's.revoked_at IS NULL', 's.expires_at > ?'], array_merge($sb, [date('Y-m-d H:i:s')]), 's.last_activity DESC', $this->page());
        $this->render('sys_security/sessions/index', ['title' => t('menu.sec_sessions'), 'pg' => $pg, 'me' => (string) di('session')->get('auth_token'), 'canEdit' => can('sys_security.sessions.edit')]);
    }

    public function revokeAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        [$sw, $sb] = $this->scope();
        $s = $this->request->isPost() ? Repo::one("SELECT s.* FROM sys_user_sessions s WHERE s.id = ? AND s.revoked_at IS NULL AND $sw", array_merge([$id], $sb)) : null;
        if ($s && di('acl')->canManageUser((int) $s['user_id'])) {
            Logger::operation('update', 'sys_user_sessions#' . $id . ' revoke');
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE id = ?', [date('Y-m-d H:i:s'), di('auth')->id(), $id]);
            $this->flash('success', t('sec.revoked'));
        }
        return $this->redirect('sys_security/sessions');
    }
}
