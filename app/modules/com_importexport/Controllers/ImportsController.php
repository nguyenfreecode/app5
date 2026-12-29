<?php
declare(strict_types=1);

namespace App\Modules\Com_importexport\Controllers;

use App\Core\BaseController;
use App\Core\Files;
use App\Core\Io\Io;
use App\Core\Io\Jobs;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Com_file\Controllers\FilesController;

/** Nhap du lieu: tai tep -> xac thuc (chay thu) -> xem loi -> chay nhap -> lich su / bao cao loi. */
class ImportsController extends BaseController
{
    protected string $permFunc = 'imports';
    protected array $actionPerm = ['upload' => 'add', 'run' => 'edit', 'report' => 'view', 'template' => 'view'];

    /** Doi tuong nguoi dung duoc nhap (it nhat 1 trong quyen them/sua). */
    private function importable(): array
    {
        return array_filter(Io::entities(), fn($e) => $e->canImport('insert') || $e->canImport('update'));
    }

    public function indexAction()
    {
        [$vw, $vb] = Jobs::visibleSql();
        $where = ["t.kind = 'import'", 't.deleted_at IS NULL', $vw];
        $bind = $vb;
        if ($st = (string) $this->request->getQuery('status', 'string', '')) {
            $where[] = 't.status = ?';
            $bind[] = $st;
        }
        $pg = Repo::page('t.*, u.username, f.original_name AS src_name', 'com_importexport_jobs t LEFT JOIN sys_user_users u ON u.id = t.created_by LEFT JOIN com_file_files f ON f.id = t.source_file_id',
            $where, $bind, 't.id DESC', $this->page());
        $this->render('com_importexport/imports/index', ['title' => t('menu.imports'), 'pg' => $pg, 'kind' => 'import', 'status' => $st]);
    }

    public function createAction()
    {
        $this->render('com_importexport/imports/create', ['title' => t('io.new_import'), 'entities' => $this->importable(), 'max' => Files::fmt(Files::maxUploadBytes()), 'xlsx' => Io::formatAvailable('xlsx')]);
    }

    public function templateAction($key = null)
    {
        $e = Io::entity((string) $key);
        $f = (string) $this->request->getQuery('format', 'string', 'xlsx');
        if (!$e || !isset($this->importable()[$e->key()]) || !in_array($f, Io::IMPORT_FORMATS, true) || !Io::formatAvailable($f)) {
            return $this->notFound();
        }
        $t = Io::template($e, $f);
        return $this->download($t['name'], $t['bytes'], $t['mime']);
    }

    private function notFound()
    {
        $this->flash('danger', t('msg.not_found'));
        return $this->redirect('com_importexport/imports');
    }

    public function uploadAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('com_importexport/imports/create');
        }
        $e = Io::entity((string) $this->post('entity'));
        $mode = (string) $this->post('mode');
        $onError = (string) $this->post('on_error');
        $up = FilesController::incoming('file')[0] ?? null;
        $back = fn(string $m) => $this->flash('danger', $m) ?? $this->redirect('com_importexport/imports/create');
        if (!$e || !isset($this->importable()[$e->key()]) || !in_array($mode, ['insert', 'update', 'upsert'], true) || !in_array($onError, ['skip', 'abort'], true)) {
            return $back(t('msg.invalid_value'));
        }
        if ($mode !== 'update' && !$e->canImport('insert') || $mode !== 'insert' && !$e->canImport('update')) {
            return $back(t('msg.forbidden'));
        }
        if (!$up) {
            return $back(t('fl.err.no_file'));
        }
        $ext = Files::ext((string) $up['name']);
        $format = $ext === 'txt' ? 'csv' : $ext;
        if (!in_array($format, Io::IMPORT_FORMATS, true) || !Io::formatAvailable($format)) {
            return $back(t('io.err.format'));
        }
        Logger::operation('create', 'import ' . $e->key());
        $jobId = Repo::insert('com_importexport_jobs', ['kind' => 'import', 'entity' => $e->key(), 'format' => $format, 'mode' => $mode, 'on_error' => $onError, 'status' => 'uploaded'], true, false);
        try {
            $fid = Files::store($up, ['visibility' => 'private', 'ref_type' => 'com_importexport_jobs', 'ref_id' => $jobId]);
        } catch (\RuntimeException $ex) {
            Repo::exec('DELETE FROM com_importexport_jobs WHERE id = ?', [$jobId]);
            return $back($ex->getMessage());
        }
        Repo::update('com_importexport_jobs', $jobId, ['source_file_id' => $fid], true, false);
        Jobs::validate($jobId);
        return $this->redirect('com_importexport/imports/view/' . $jobId);
    }

    public function viewAction($id = null)
    {
        $j = Jobs::load((int) $id);
        if (!$j || $j['kind'] !== 'import' || $j['deleted_at']) {
            return $this->notFound();
        }
        $this->render('com_importexport/imports/view', [
            'title' => t('io.import_job') . ' #' . $j['id'], 'j' => $j, 'e' => Io::entity((string) $j['entity']),
            'src' => $j['source_file_id'] ? Repo::find('com_file_files', (int) $j['source_file_id'], true) : null,
            'errors' => Repo::all("SELECT * FROM com_importexport_job_rows WHERE job_id = ? AND status = 'error' ORDER BY row_no LIMIT 200", [$j['id']]),
            'samples' => Repo::all("SELECT * FROM com_importexport_job_rows WHERE job_id = ? AND status = 'ok' ORDER BY row_no LIMIT 20", [$j['id']]),
        ]);
    }

    public function runAction()
    {
        $j = $this->request->isPost() ? Jobs::load((int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$j || $j['kind'] !== 'import') {
            return $this->notFound();
        }
        if ($j['status'] !== 'validated' || (int) $j['valid_rows'] === 0 && (int) $j['error_rows'] === 0) {
            $this->flash('danger', t('io.err.not_runnable'));
            return $this->redirect('com_importexport/imports/view/' . $j['id']);
        }
        $e = Io::entity((string) $j['entity']);
        if (!$e || !isset($this->importable()[$e->key()])) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('com_importexport/imports/view/' . $j['id']);
        }
        Logger::operation('create', 'import run ' . $j['entity'] . ' job#' . $j['id']);
        Jobs::run((int) $j['id']);
        $this->flash(Repo::val('SELECT status FROM com_importexport_jobs WHERE id = ?', [$j['id']]) === 'completed' ? 'success' : 'danger', t('io.done'));
        return $this->redirect('com_importexport/imports/view/' . $j['id']);
    }

    /** Bao cao loi (CSV) cua mot job. */
    public function reportAction($id = null)
    {
        $j = Jobs::load((int) $id);
        if (!$j) {
            return $this->notFound();
        }
        $h = fopen('php://temp', 'r+');
        fputcsv($h, [t('io.row'), t('field.status'), t('io.message'), t('io.data')], ',', '"', '');
        foreach (Repo::all("SELECT * FROM com_importexport_job_rows WHERE job_id = ? AND status = 'error' ORDER BY row_no", [$j['id']]) as $r) {
            $m = (string) $r['message'];
            fputcsv($h, [$r['row_no'], 'error', $m !== '' && strpbrk($m[0], '=+-@') ? "'" . $m : $m, $r['data']], ',', '"', '');
        }
        rewind($h);
        return $this->download('import_errors_' . $j['id'] . '.csv', "\xEF\xBB\xBF" . stream_get_contents($h), 'text/csv');
    }

    public function deleteAction()
    {
        $j = $this->request->isPost() ? Jobs::load((int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$j || $j['status'] === 'running') {
            return $this->notFound();
        }
        Logger::operation('delete', 'import job#' . $j['id']);
        Repo::softDelete('com_importexport_jobs', (int) $j['id']);
        $this->flash('success', t('msg.deleted'));
        return $this->redirect('com_importexport/' . ($j['kind'] === 'export' ? 'exports' : 'imports'));
    }
}
