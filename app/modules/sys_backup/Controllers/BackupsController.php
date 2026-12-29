<?php
declare(strict_types=1);

namespace App\Modules\Sys_backup\Controllers;

use App\Core\Backup\Backup;
use App\Core\Backup\Keys;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Danh sach ban sao luu: tao thu cong, tai ve, tai len, kiem tra toan ven, khoa/mo khoa, xoa (thung rac), phuc hoi. */
class BackupsController extends BaseController
{
    use SuperOnly;

    protected string $permFunc = 'backups';
    protected array $postOnly = ['run', 'encrypt'];
    protected array $actionPerm = ['run' => 'add', 'encrypt' => 'edit', 'upload' => 'add', 'download' => 'view', 'verify' => 'edit', 'lock' => 'edit', 'purge' => 'delete', 'confirm' => 'view'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $where = [$trash ? 'b.deleted_at IS NOT NULL' : 'b.deleted_at IS NULL'];
        $bind = [];
        $type = (string) $this->request->getQuery('type', 'string', '');
        if (in_array($type, Backup::TYPES, true)) {
            $where[] = 'b.backup_type = ?';
            $bind[] = $type;
        }
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(b.file_name LIKE ? OR b.note LIKE ?)';
            $l = '%' . Repo::likeEscape($q) . '%';
            array_push($bind, $l, $l);
        }
        $pg = Repo::page('b.*, s.name AS schedule_name', 'sys_backup_backups b LEFT JOIN sys_backup_schedules s ON s.id = b.schedule_id', $where, $bind, 'b.id DESC', $this->page());
        $sum = Repo::one("SELECT COUNT(*) n, COALESCE(SUM(size_bytes),0) sz, MAX(CASE WHEN status='completed' THEN finished_at END) last_ok FROM sys_backup_backups WHERE deleted_at IS NULL");
        $this->render('sys_backup/backups/index', ['title' => t('menu.backups'), 'pg' => $pg, 'q' => $q, 'type' => $type, 'trash' => $trash, 'sum' => $sum, 'free' => Backup::freeSpace(), 'encrypted' => Keys::current() !== '']);
    }

    public function runAction()
    {
        $type = (string) $this->post('backup_type', 'full');
        Logger::operation('create', 'sys_backup_backups manual ' . $type);
        [$ok, $msg] = Backup::create($type, 'manual', null, (string) $this->post('note', ''));
        $this->flash($ok ? 'success' : 'danger', $ok ? t('bk.created', ['f' => $msg]) : $msg);
        if ($ok && $this->request->getPost('verify')) {
            $b = Repo::one('SELECT id FROM sys_backup_backups WHERE file_name = ?', [$msg]);
            [$vok, $vmsg] = Backup::verify((int) $b['id'], false);
            $this->flash($vok ? 'success' : 'danger', t($vok ? 'bk.verify_ok' : 'bk.verify_fail') . ': ' . $vmsg);
        }
        return $this->redirect('sys_backup/backups');
    }

    /** Bat / tat ma hoa AES-256 cho ban sao luu tao tu nay ve sau. */
    public function encryptAction()
    {
        $on = (bool) $this->request->getPost('enabled');
        $pw = (string) $this->request->getPost('password');
        if ($on && mb_strlen($pw) < 12) {
            $this->flash('danger', t('msg.password_too_short', ['min' => 12]));
        } else {
            Logger::operation('update', 'backup encryption ' . ($on ? 'on' : 'off'));
            $on ? Keys::set($pw) : Keys::disable();
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_backup/backups');
    }

    public function uploadAction()
    {
        $f = $_FILES['file'] ?? null;
        Logger::operation('create', 'sys_backup_backups upload');
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $this->flash('danger', t('bk.err.upload'));
        } else {
            [$ok, $msg] = Backup::register($f['tmp_name'], (string) $this->post('note', ''), (string) $this->request->getPost('password'));
            $this->flash($ok ? 'success' : 'danger', $ok ? t('bk.uploaded') : $msg);
        }
        return $this->redirect('sys_backup/backups');
    }

    private function one(): ?array
    {
        $b = $this->request->isPost() ? Repo::find('sys_backup_backups', (int) $this->request->getPost('id', 'int', 0)) : null;
        return $b ?: null;
    }

    public function verifyAction()
    {
        $b = $this->one();
        if (!$b || $b['deleted_at'] !== null) {
            return $this->redirect('sys_backup/backups');
        }
        Logger::operation('update', 'sys_backup_backups#' . $b['id'] . ' verify');
        [$ok, $msg] = Backup::verify((int) $b['id'], (bool) $this->request->getPost('deep'));
        $this->flash($ok ? 'success' : 'danger', t($ok ? 'bk.verify_ok' : 'bk.verify_fail') . ': ' . $msg);
        return $this->redirect('sys_backup/backups');
    }

    public function lockAction()
    {
        if ($b = $this->one()) {
            Logger::operation('update', 'sys_backup_backups#' . $b['id'] . ' lock');
            Repo::update('sys_backup_backups', (int) $b['id'], ['is_locked' => $b['is_locked'] ? 0 : 1]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_backup/backups');
    }

    public function deleteAction()
    {
        $b = $this->one();
        if ($b && $b['deleted_at'] === null) {
            Logger::operation('delete', 'sys_backup_backups#' . $b['id']);
            Repo::softDelete('sys_backup_backups', (int) $b['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_backup/backups');
    }

    public function restoreAction()
    {
        $b = $this->one();
        if ($b && $b['deleted_at'] !== null) {
            Logger::operation('restore', 'sys_backup_backups#' . $b['id']);
            Repo::restore('sys_backup_backups', (int) $b['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys_backup/backups?trash=1');
    }

    /** Xoa han tep (chi ban da nam trong thung rac). */
    public function purgeAction()
    {
        $b = $this->one();
        if ($b && $b['deleted_at'] !== null) {
            Logger::operation('delete', 'sys_backup_backups#' . $b['id'] . ' purge file');
            Backup::purgeFile($b);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_backup/backups?trash=1');
    }

    public function downloadAction($id = null)
    {
        $b = Repo::find('sys_backup_backups', (int) $id);
        if (!$b || !$b['file_name'] || !is_file(Backup::path($b['file_name']))) {
            $this->flash('danger', t('bk.err.missing_file'));
            return $this->redirect('sys_backup/backups');
        }
        Logger::operation('view', 'sys_backup_backups#' . $b['id'] . ' download');
        $this->view->disable();
        $p = Backup::path($b['file_name']);
        $this->response->setContentType('application/zip');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $b['file_name'] . '"');
        $this->response->setHeader('Content-Length', (string) filesize($p));
        $this->response->setHeader('X-Content-Type-Options', 'nosniff');
        $this->response->sendHeaders();
        while (ob_get_level()) {
            ob_end_clean();
        }
        readfile($p);
        exit;
    }

    /** Man hinh xac nhan phuc hoi (go ma RESTORE). */
    public function confirmAction($id = null)
    {
        $b = Repo::find('sys_backup_backups', (int) $id);
        if (!$b || $b['status'] !== 'completed' || !$b['file_name'] || !is_file(Backup::path($b['file_name']))) {
            $this->flash('danger', t('bk.err.missing_file'));
            return $this->redirect('sys_backup/backups');
        }
        $this->render('sys_backup/backups/confirm', ['title' => t('bk.restore') . ' #' . $b['id'], 'b' => $b, 'canRestore' => can('sys_backup.restores.add')]);
    }
}
