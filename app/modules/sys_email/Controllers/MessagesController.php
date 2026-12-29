<?php
declare(strict_types=1);

namespace App\Modules\Sys_email\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Mail\Mail;
use App\Core\Repo;

/** Lich su gui email + hang doi: xem chi tiet/cac lan thu, gui lai, huy, xu ly hang doi. Nguoi khong phai quan tri he thong chi thay email do minh tao. */
class MessagesController extends BaseController
{
    protected string $permFunc = 'messages';
    protected array $actionPerm = ['resend' => 'edit', 'cancel' => 'edit', 'process' => 'edit'];

    private function own(string $a = 'm'): array
    {
        return di('acl')->isSuper() ? ['1=1', []] : ["$a.created_by = ?", [di('auth')->id()]];
    }

    private function find($id): ?array
    {
        [$w, $b] = $this->own();
        return Repo::one("SELECT m.* FROM sys_email_messages m WHERE m.id = ? AND $w", array_merge([(int) $id], $b));
    }

    public function indexAction()
    {
        [$w, $b] = $this->own();
        $where = [$w, 'm.deleted_at IS NULL'];
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $st = (string) $this->request->getQuery('status', 'string', '');
        $src = (string) $this->request->getQuery('source', 'string', '');
        $from = (string) $this->request->getQuery('from', 'string', '');
        $to = (string) $this->request->getQuery('to', 'string', '');
        if ($q !== '') {
            $where[] = '(m.to_email LIKE ? OR m.subject LIKE ?)';
            $l = '%' . Repo::likeEscape($q) . '%';
            array_push($b, $l, $l);
        }
        if (in_array($st, ['queued', 'sending', 'sent', 'failed', 'cancelled'], true)) {
            $where[] = 'm.status = ?';
            $b[] = $st;
        }
        if (preg_match('/^[a-z_]{1,30}$/', $src)) {
            $where[] = 'm.source = ?';
            $b[] = $src;
        }
        if (preg_match('/^\d{4}-\d\d-\d\d$/', $from)) {
            $where[] = 'm.created_at >= ?';
            $b[] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d\d-\d\d$/', $to)) {
            $where[] = 'm.created_at <= ?';
            $b[] = $to . ' 23:59:59';
        }
        $pg = Repo::page('m.id, m.to_email, m.subject, m.status, m.attempts, m.max_attempts, m.source, m.created_at, m.sent_at, m.last_error, m.batch_id', 'sys_email_messages m', $where, $b, 'm.id DESC', $this->page());
        [$w2, $b2] = $this->own();
        $stats = Repo::all("SELECT m.status, COUNT(*) c FROM sys_email_messages m WHERE m.deleted_at IS NULL AND $w2 GROUP BY m.status", $b2);
        $sources = array_column(Repo::all('SELECT DISTINCT source FROM sys_email_messages ORDER BY source'), 'source');
        $this->render('sys_email/messages/index', ['title' => t('menu.mail_messages'), 'pg' => $pg, 'q' => $q, 'st' => $st, 'src' => $src, 'from' => $from, 'to' => $to,
            'stats' => array_column($stats, 'c', 'status'), 'sources' => $sources, 'canEdit' => can('sys_email.messages.edit')]);
    }

    public function viewAction($id = null)
    {
        $m = $this->find($id);
        if (!$m) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_email/messages');
        }
        Logger::operation('view', 'sys_email_messages#' . $m['id']);
        $this->render('sys_email/messages/view', ['title' => t('ml.message') . ' #' . $m['id'], 'm' => $m,
            'attempts' => Repo::all('SELECT * FROM sys_email_attempts WHERE message_id = ? ORDER BY attempt_no', [$m['id']]), 'canEdit' => can('sys_email.messages.edit')]);
    }

    private function act(string $what)
    {
        $m = $this->request->isPost() ? $this->find($this->request->getPost('id', 'int', 0)) : null;
        if (!$m) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_email/messages');
        }
        Logger::operation('update', "sys_email_messages#{$m['id']} $what");
        if ($what === 'cancel' && in_array($m['status'], ['queued'], true)) {
            Repo::exec("UPDATE sys_email_messages SET status = 'cancelled', updated_at = ?, updated_by = ? WHERE id = ? AND status = 'queued'", [Repo::now(), Repo::uid(), $m['id']]);
        } elseif ($what === 'resend' && in_array($m['status'], ['failed', 'cancelled'], true)) {
            Repo::exec("UPDATE sys_email_messages SET status = 'queued', max_attempts = attempts + 3, next_attempt_at = ?, last_error = NULL, updated_at = ?, updated_by = ? WHERE id = ?", [Repo::now(), Repo::now(), Repo::uid(), $m['id']]);
            Mail::process(1, null, (int) $m['id']);
        } else {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect('sys_email/messages/view/' . $m['id']);
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_email/messages/view/' . $m['id']);
    }

    public function resendAction()
    {
        return $this->act('resend');
    }

    public function cancelAction()
    {
        return $this->act('cancel');
    }

    /** Xu ly ngay hang doi (khong can cho cron). */
    public function processAction()
    {
        if (!di('acl')->isSuper()) {
            $this->response->setStatusCode(403, 'Forbidden');
            return $this->render('partials/403');
        }
        Logger::operation('other', 'sys_email process queue');
        $r = Mail::process(50);
        $this->flash('info', t('ml.processed', ['sent' => $r['sent'], 'failed' => $r['failed'], 'retry' => $r['retry']]));
        return $this->redirect('sys_email/messages');
    }
}
