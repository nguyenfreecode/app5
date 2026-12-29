<?php
declare(strict_types=1);

namespace App\Modules\Sys_security\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Security\Sec;

/** Canh bao bat thuong: xem, xac nhan, dong. */
class EventsController extends BaseController
{
    protected string $permFunc = 'events';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['handle' => 'edit', 'scan' => 'edit'];

    public function indexAction()
    {
        $st = (string) $this->request->getQuery('status', 'string', 'open');
        $sev = (string) $this->request->getQuery('severity', 'string', '');
        $where = ['1=1'];
        $b = [];
        if (in_array($st, ['open', 'ack', 'closed'], true)) {
            $where[] = 'e.status = ?';
            $b[] = $st;
        }
        if (in_array($sev, ['info', 'warning', 'critical'], true)) {
            $where[] = 'e.severity = ?';
            $b[] = $sev;
        }
        $pg = Repo::page('e.*', 'sys_security_events e', $where, $b, 'e.id DESC', $this->page());
        foreach ($pg['rows'] as &$r) {
            $r['text'] = Sec::detailText((string) $r['detail']);
        }
        $this->render('sys_security/events/index', ['title' => t('menu.sec_events'), 'pg' => $pg, 'st' => $st, 'sev' => $sev, 'open' => (int) Repo::val("SELECT COUNT(*) FROM sys_security_events WHERE status = 'open'"), 'canEdit' => can('sys_security.events.edit')]);
    }

    public function handleAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        $st = (string) $this->request->getPost('status', 'string', '');
        if ($this->request->isPost() && $id && in_array($st, ['ack', 'closed', 'open'], true)) {
            Logger::operation('update', 'sys_security_events#' . $id . ' ' . $st);
            Repo::exec('UPDATE sys_security_events SET status = ?, handled_by = ?, handled_at = ? WHERE id = ?', [$st, di('auth')->id(), date('Y-m-d H:i:s'), $id]);
        }
        return $this->redirect('sys_security/events');
    }

    public function scanAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('update', 'sys_security scan');
            $this->flash('success', t('sec.scan_done') . ': ' . Sec::scan());
        }
        return $this->redirect('sys_security/events');
    }
}
