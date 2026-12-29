<?php
declare(strict_types=1);

namespace App\Modules\Sys_log\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Operation Log: chi doc/tim kiem. Khong co action sua/xoa; DB co trigger chan UPDATE/DELETE. */
class OperationsController extends BaseController
{
    protected string $permFunc = 'operations';
    private const TYPES = ['login', 'logout', 'login_failed', 'create', 'update', 'delete', 'restore', 'approve', 'lock', 'unlock', 'reset_password', 'view', 'other'];

    private function filters(): array
    {
        $g = $this->request;
        $where = ['1=1'];
        $bind = [];
        if ($q = trim((string) $g->getQuery('q', 'string', ''))) {
            $where[] = '(l.description LIKE ? OR l.url LIKE ?)';
            $bind[] = $bind[] = '%' . Repo::likeEscape($q) . '%';
        }
        if ($u = trim((string) $g->getQuery('user', 'string', ''))) {
            $where[] = 'l.username LIKE ?';
            $bind[] = '%' . Repo::likeEscape($u) . '%';
        }
        if (($t = (string) $g->getQuery('type', 'string', '')) && in_array($t, self::TYPES, true)) {
            $where[] = 'l.operation_type = ?';
            $bind[] = $t;
        }
        if ($m = (string) $g->getQuery('module', 'string', '')) {
            $where[] = 'l.module = ?';
            $bind[] = $m;
        }
        if ($ip = trim((string) $g->getQuery('ip', 'string', ''))) {
            $where[] = 'l.ip = ?';
            $bind[] = $ip;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $g->getQuery('from'))) {
            $where[] = 'l.created_at >= ?';
            $bind[] = $g->getQuery('from') . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $g->getQuery('to'))) {
            $where[] = 'l.created_at <= ?';
            $bind[] = $g->getQuery('to') . ' 23:59:59';
        }
        return [$where, $bind];
    }

    public function indexAction()
    {
        [$where, $bind] = $this->filters();
        $pg = Repo::page('l.*', 'sys_log_operation_logs l', $where, $bind, 'l.id DESC', $this->page());
        $this->render('sys_log/operations/index', ['title' => t('menu.operations'), 'pg' => $pg, 'types' => self::TYPES, 'f' => $_GET]);
    }

    public function viewAction($id = null)
    {
        $log = Repo::one('SELECT * FROM sys_log_operation_logs WHERE id = ?', [(int) $id]);
        if (!$log) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_log/operations');
        }
        $changes = Repo::all('SELECT id, table_name, record_id, action, changed_fields FROM sys_log_data_logs WHERE operation_log_id = ? ORDER BY id', [$log['id']]);
        $this->render('sys_log/operations/view', ['title' => t('menu.operations') . ' #' . $log['id'], 'log' => $log, 'changes' => $changes]);
    }

    public function exportAction()
    {
        [$where, $bind] = $this->filters();
        $rows = Repo::all('SELECT l.* FROM sys_log_operation_logs l WHERE ' . implode(' AND ', $where) . ' ORDER BY l.id DESC LIMIT 20000', $bind);
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['id', 'time', 'user', 'module', 'controller', 'action', 'type', 'description', 'ip', 'url']);
        foreach ($rows as $r) {
            $safe = fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v; // chong CSV injection
            fputcsv($fh, [$r['id'], $r['created_at'], $safe($r['username']), $r['module'], $r['controller'], $r['action'], $r['operation_type'], $safe($r['description']), $r['ip'], $safe($r['url'])]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $this->download('operation_logs_' . date('Ymd_His') . '.csv', $csv, 'text/csv');
    }
}
