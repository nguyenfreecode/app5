<?php
declare(strict_types=1);

namespace App\Modules\Sys018\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Lich su chay / xuat bao cao: moi nguoi xem lich su cua minh; quan tri toan quyen xem tat ca. */
class HistoryController extends BaseController
{
    protected string $permFunc = 'history';

    public function indexAction()
    {
        $uid = (int) di('auth')->id();
        $all = di('acl')->isSuper();
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $where = [$trash ? 'r.deleted_at IS NOT NULL' : 'r.deleted_at IS NULL'];
        $b = [];
        if (!$all) {
            $where[] = 'r.user_id = ?';
            $b[] = $uid;
        }
        $fmt = (string) $this->request->getQuery('format', 'string', '');
        $st = (string) $this->request->getQuery('status', 'string', '');
        $tp = (int) $this->request->getQuery('template', 'int', 0);
        $from = (string) $this->request->getQuery('from', 'string', '');
        $to = (string) $this->request->getQuery('to', 'string', '');
        if (in_array($fmt, ['view', 'xlsx', 'pdf', 'csv', 'json'], true)) {
            $where[] = 'r.format = ?';
            $b[] = $fmt;
        }
        if (in_array($st, ['ok', 'error'], true)) {
            $where[] = 'r.status = ?';
            $b[] = $st;
        }
        if ($tp > 0) {
            $where[] = 'r.template_id = ?';
            $b[] = $tp;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'r.created_at >= ?';
            $b[] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'r.created_at <= ?';
            $b[] = $to . ' 23:59:59';
        }
        $pg = Repo::page('r.*, u.username, t.id AS tid, t.deleted_at AS tdel', 'sys018runs r LEFT JOIN sys003users u ON u.id = r.user_id LEFT JOIN sys018templates t ON t.id = r.template_id', $where, $b, 'r.id DESC', $this->page());
        $this->render('sys018/history/index', ['title' => t('menu.rpt_history'), 'pg' => $pg, 'fmt' => $fmt, 'st' => $st, 'from' => $from, 'to' => $to, 'trash' => $trash, 'all' => $all, 'canDel' => can('sys018.history.delete')]);
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys018runs', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && ($r['user_id'] == di('auth')->id() || di('acl')->isSuper())) {
            Logger::operation('delete', 'sys018runs#' . $r['id']);
            Repo::softDelete('sys018runs', (int) $r['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys018/history');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys018runs', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null && ($r['user_id'] == di('auth')->id() || di('acl')->isSuper())) {
            Logger::operation('restore', 'sys018runs#' . $r['id']);
            Repo::restore('sys018runs', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys018/history?trash=1');
    }
}
