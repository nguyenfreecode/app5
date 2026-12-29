<?php
declare(strict_types=1);

namespace App\Modules\Sys_log\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Data Change Log: du lieu truoc/sau moi lan sua. Chi doc. */
class DatalogsController extends BaseController
{
    protected string $permFunc = 'datalogs';

    public function indexAction()
    {
        $g = $this->request;
        $where = ['1=1'];
        $bind = [];
        if ($t = trim((string) $g->getQuery('table', 'string', ''))) {
            $where[] = 'l.table_name = ?';
            $bind[] = $t;
        }
        if ($r = trim((string) $g->getQuery('record', 'string', ''))) {
            $where[] = 'l.record_id = ?';
            $bind[] = $r;
        }
        if ($u = trim((string) $g->getQuery('user', 'string', ''))) {
            $where[] = 'l.username LIKE ?';
            $bind[] = '%' . Repo::likeEscape($u) . '%';
        }
        if (($a = (string) $g->getQuery('action', 'string', '')) && in_array($a, ['insert', 'update', 'delete', 'restore'], true)) {
            $where[] = 'l.action = ?';
            $bind[] = $a;
        }
        if ($q = trim((string) $g->getQuery('q', 'string', ''))) {
            $where[] = '(l.changed_fields LIKE ? OR l.old_data LIKE ? OR l.new_data LIKE ?)';
            array_push($bind, ...array_fill(0, 3, '%' . Repo::likeEscape($q) . '%'));
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $g->getQuery('from'))) {
            $where[] = 'l.created_at >= ?';
            $bind[] = $g->getQuery('from') . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $g->getQuery('to'))) {
            $where[] = 'l.created_at <= ?';
            $bind[] = $g->getQuery('to') . ' 23:59:59';
        }
        $pg = Repo::page('l.id, l.operation_log_id, l.table_name, l.record_id, l.action, l.changed_fields, l.username, l.ip, l.created_at', 'sys_log_data_logs l', $where, $bind, 'l.id DESC', $this->page());
        $tables = array_column(Repo::all('SELECT DISTINCT table_name FROM sys_log_data_logs ORDER BY table_name'), 'table_name');
        $this->render('sys_log/datalogs/index', ['title' => t('menu.datalogs'), 'pg' => $pg, 'f' => $_GET, 'tables' => $tables]);
    }

    public function viewAction($id = null)
    {
        $log = Repo::one('SELECT * FROM sys_log_data_logs WHERE id = ?', [(int) $id]);
        if (!$log) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_log/datalogs');
        }
        $old = $log['old_data'] ? (json_decode($log['old_data'], true) ?: []) : [];
        $new = $log['new_data'] ? (json_decode($log['new_data'], true) ?: []) : [];
        $keys = array_keys($new + $old);
        $this->render('sys_log/datalogs/view', ['title' => t('menu.datalogs') . ' #' . $log['id'], 'log' => $log, 'old' => $old, 'new' => $new, 'keys' => $keys]);
    }
}
