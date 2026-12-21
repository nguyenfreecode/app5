<?php
declare(strict_types=1);

namespace App\Modules\Sys024\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Phien dang nhap dang hoat dong: xem va thu hoi. */
class SessionsController extends BaseController
{
    protected string $permFunc = 'sessions';
    protected array $actionPerm = ['revoke' => 'edit'];

    public function indexAction()
    {
        $pg = Repo::page('s.*, u.username, u.full_name', 'sys003sessions s JOIN sys003users u ON u.id = s.user_id', ['s.revoked_at IS NULL', 's.expires_at > ?'], [date('Y-m-d H:i:s')], 's.last_activity DESC', $this->page());
        $this->render('sys024/sessions/index', ['title' => t('menu.sec_sessions'), 'pg' => $pg, 'me' => (string) di('session')->get('auth_token'), 'canEdit' => can('sys024.sessions.edit')]);
    }

    public function revokeAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        $s = $this->request->isPost() ? Repo::one('SELECT * FROM sys003sessions WHERE id = ? AND revoked_at IS NULL', [$id]) : null;
        if ($s) {
            Logger::operation('update', 'sys003sessions#' . $id . ' revoke');
            Repo::exec('UPDATE sys003sessions SET revoked_at = ?, revoked_by = ? WHERE id = ?', [date('Y-m-d H:i:s'), di('auth')->id(), $id]);
            $this->flash('success', t('sec.revoked'));
        }
        return $this->redirect('sys024/sessions');
    }
}
