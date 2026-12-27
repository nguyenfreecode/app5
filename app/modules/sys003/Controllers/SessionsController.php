<?php
declare(strict_types=1);

namespace App\Modules\Sys003\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Quan ly phien dang nhap: xem, thu hoi (buoc dang xuat) tung phien hoac moi phien cua mot user. */
class SessionsController extends BaseController
{
    protected string $permFunc = 'sessions';
    protected array $actionPerm = ['revoke' => 'delete', 'revoke-user' => 'delete'];

    private function scope(): array
    {
        $s = di('acl')->scope('sys003.sessions.view');
        if ($s === null) {
            return ['1=1', []];
        }
        [$ph, $b] = Repo::in($s);
        return ["EXISTS (SELECT 1 FROM sys003user_nodes un WHERE un.user_id = s.user_id AND un.node_id IN ($ph))", $b];
    }

    public function indexAction()
    {
        [$sw, $sb] = $this->scope();
        $where = [$sw];
        $bind = $sb;
        $all = (bool) $this->request->getQuery('all', 'int', 0);
        if (!$all) {
            $where[] = 's.revoked_at IS NULL AND s.expires_at > ?';
            $bind[] = Repo::now();
        }
        if ($uid = (int) $this->request->getQuery('user', 'int', 0)) {
            $where[] = 's.user_id = ?';
            $bind[] = $uid;
        }
        $pg = Repo::page('s.*, u.username, u.full_name', 'sys003sessions s JOIN sys003users u ON u.id = s.user_id', $where, $bind, 's.id DESC', $this->page());
        $this->render('sys003/sessions/index', ['title' => t('menu.sessions'), 'pg' => $pg, 'all' => $all, 'current' => (string) di('session')->get('auth_token')]);
    }

    public function revokeAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        [$sw, $sb] = $this->scope();
        $row = $this->request->isPost() ? Repo::one("SELECT s.* FROM sys003sessions s WHERE s.id = ? AND $sw", array_merge([$id], $sb)) : null;
        if ($row && $row['revoked_at'] === null && di('acl')->canManageUser((int) $row['user_id'])) {
            Repo::exec('UPDATE sys003sessions SET revoked_at = ?, revoked_by = ? WHERE id = ?', [Repo::now(), di('auth')->id(), $id]);
            Logger::operation('logout', 'revoke session #' . $id . ' of user #' . $row['user_id']);
            $this->flash('success', t('msg.session_revoked_ok'));
        }
        return $this->redirect('sys003/sessions');
    }
}
