<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Lich su su co: xac nhan, dong thu cong, ghi chu, xoa mem/khoi phuc. */
class IncidentsController extends BaseController
{
    protected string $permFunc = 'incidents';
    protected array $actionPerm = ['ack' => 'edit', 'resolve' => 'edit'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $where = [$trash ? 'i.deleted_at IS NOT NULL' : 'i.deleted_at IS NULL'];
        $b = [];
        $st = (string) $this->request->getQuery('status', 'string', '');
        $sv = (string) $this->request->getQuery('severity', 'string', '');
        $ck = (string) $this->request->getQuery('check', 'string', '');
        if (in_array($st, ['open', 'acknowledged', 'resolved'], true)) {
            $where[] = 'i.status = ?';
            $b[] = $st;
        }
        if (in_array($sv, ['warning', 'critical'], true)) {
            $where[] = 'i.severity = ?';
            $b[] = $sv;
        }
        if (preg_match('/^[a-z_]{1,40}$/', $ck)) {
            $where[] = 'i.check_code = ?';
            $b[] = $ck;
        }
        $pg = Repo::page('i.*, u.username AS acked_name', 'sys_monitor_incidents i LEFT JOIN sys_user_users u ON u.id = i.acked_by', $where, $b, 'i.id DESC', $this->page());
        $sum = array_column(Repo::all("SELECT status, COUNT(*) c FROM sys_monitor_incidents WHERE deleted_at IS NULL GROUP BY status"), 'c', 'status');
        $this->render('sys_monitor/incidents/index', ['title' => t('menu.mon_incidents'), 'pg' => $pg, 'st' => $st, 'sv' => $sv, 'ck' => $ck, 'trash' => $trash, 'sum' => $sum,
            'checks' => array_column(Repo::all('SELECT code FROM sys_monitor_checks ORDER BY id'), 'code'), 'canEdit' => can('sys_monitor.incidents.edit'), 'canDel' => can('sys_monitor.incidents.delete')]);
    }

    private function one(): ?array
    {
        return $this->request->isPost() ? (Repo::find('sys_monitor_incidents', (int) $this->request->getPost('id', 'int', 0), true) ?: null) : null;
    }

    public function ackAction()
    {
        $i = $this->one();
        if ($i && $i['status'] === 'open') {
            Logger::operation('update', 'sys_monitor_incidents#' . $i['id'] . ' ack');
            Repo::update('sys_monitor_incidents', (int) $i['id'], ['status' => 'acknowledged', 'acked_by' => Repo::uid(), 'acked_at' => Repo::now(), 'note' => mb_substr((string) $this->post('note', ''), 0, 480) ?: null]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_monitor/incidents');
    }

    public function resolveAction()
    {
        $i = $this->one();
        if ($i && $i['status'] !== 'resolved') {
            Logger::operation('update', 'sys_monitor_incidents#' . $i['id'] . ' resolve');
            Repo::update('sys_monitor_incidents', (int) $i['id'], ['status' => 'resolved', 'resolved_at' => Repo::now(), 'auto_resolved' => 0, 'note' => mb_substr((string) $this->post('note', ''), 0, 480) ?: $i['note']]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_monitor/incidents');
    }

    public function deleteAction()
    {
        $i = $this->one();
        if ($i && $i['deleted_at'] === null && $i['status'] === 'resolved') {
            Logger::operation('delete', 'sys_monitor_incidents#' . $i['id']);
            Repo::softDelete('sys_monitor_incidents', (int) $i['id']);
            $this->flash('success', t('msg.deleted'));
        } elseif ($i && $i['deleted_at'] === null) {
            $this->flash('danger', t('mon.err.delete_open'));
        }
        return $this->redirect('sys_monitor/incidents');
    }

    public function restoreAction()
    {
        $i = $this->one();
        if ($i && $i['deleted_at'] !== null) {
            Logger::operation('restore', 'sys_monitor_incidents#' . $i['id']);
            Repo::restore('sys_monitor_incidents', (int) $i['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys_monitor/incidents?trash=1');
    }
}
