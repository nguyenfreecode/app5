<?php
declare(strict_types=1);

namespace App\Modules\Com_notification\Controllers;

use App\Core\BaseController;
use App\Core\Notify;
use App\Core\Repo;

/** Hop thu thong bao cua chinh nguoi dung (chi can dang nhap; luon chi thay thong bao cua minh). */
class InboxController extends BaseController
{
    protected string $permFunc = '';

    private function uid(): int
    {
        return (int) di('auth')->id();
    }

    public function indexAction()
    {
        $where = ['r.user_id = ?', 'r.hidden_at IS NULL', 'n.deleted_at IS NULL'];
        $bind = [$this->uid()];
        $f = (string) $this->request->getQuery('f', 'string', 'all');
        if ($f === 'unread') {
            $where[] = 'r.read_at IS NULL';
        }
        $c = (string) $this->request->getQuery('category', 'string', '');
        if (in_array($c, Notify::CATEGORIES, true)) {
            $where[] = 'n.category = ?';
            $bind[] = $c;
        }
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(n.title LIKE ? OR n.body LIKE ?)';
            array_push($bind, '%' . Repo::likeEscape($q) . '%', '%' . Repo::likeEscape($q) . '%');
        }
        $pg = Repo::page('n.*, r.id AS rid, r.read_at', 'com_notification_recipients r JOIN com_notification_notifications n ON n.id = r.notification_id', $where, $bind, 'n.id DESC', $this->page());
        $this->render('com_notification/inbox/index', ['title' => t('nt.inbox'), 'pg' => $pg, 'f' => $f, 'cat' => $c, 'q' => $q, 'unread' => Notify::unreadCount($this->uid())]);
    }

    /** Mo thong bao: danh dau da doc roi chuyen den lien ket. */
    public function openAction($id = null)
    {
        $n = Repo::one('SELECT n.* FROM com_notification_recipients r JOIN com_notification_notifications n ON n.id = r.notification_id AND n.deleted_at IS NULL WHERE r.user_id = ? AND n.id = ?', [$this->uid(), (int) $id]);
        if (!$n) {
            return $this->redirect('com_notification/inbox');
        }
        Notify::markRead($this->uid(), (int) $n['id']);
        return $this->redirect($n['link'] ?: 'com_notification/inbox');
    }

    public function readAction()
    {
        if ($this->request->isPost()) {
            Notify::markRead($this->uid(), (int) $this->request->getPost('id', 'int', 0) ?: null);
        }
        return $this->redirect('com_notification/inbox' . ((string) $this->request->getPost('f') === 'unread' ? '?f=unread' : ''));
    }

    public function hideAction()
    {
        if ($this->request->isPost()) {
            Repo::exec('UPDATE com_notification_recipients SET hidden_at = ?, read_at = COALESCE(read_at, ?) WHERE user_id = ? AND notification_id = ?',
                [Repo::now(), Repo::now(), $this->uid(), (int) $this->request->getPost('id', 'int', 0)]);
        }
        return $this->redirect('com_notification/inbox');
    }

    /** JSON cho chuong thong bao (lam moi dinh ky). */
    public function summaryAction()
    {
        $items = [];
        foreach (Notify::latest($this->uid(), 6) as $n) {
            $items[] = ['id' => (int) $n['id'], 'title' => Notify::text($n)[0], 'level' => $n['level'], 'unread' => $n['read_at'] === null, 'time' => fmt_datetime($n['created_at']), 'url' => url('com_notification/inbox/open/' . $n['id'])];
        }
        $this->response->setJsonContent(['unread' => Notify::unreadCount($this->uid()), 'items' => $items])->send();
        exit;
    }
}
