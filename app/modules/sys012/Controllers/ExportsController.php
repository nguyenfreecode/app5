<?php
declare(strict_types=1);

namespace App\Modules\Sys012\Controllers;

use App\Core\BaseController;
use App\Core\Io\Io;
use App\Core\Io\Jobs;
use App\Core\Logger;
use App\Core\Repo;

/** Xuat du lieu ra CSV / XLSX / PDF / JSON theo pham vi quyen cua nguoi dung; luu lich su + tep ket qua. */
class ExportsController extends BaseController
{
    protected string $permFunc = 'exports';
    protected array $actionPerm = ['run' => 'add'];

    private function exportable(): array
    {
        return array_filter(Io::entities(), fn($e) => $e->canExport());
    }

    public function indexAction()
    {
        [$vw, $vb] = Jobs::visibleSql();
        $pg = Repo::page('t.*, u.username, f.original_name AS res_name', 'sys012jobs t LEFT JOIN sys003users u ON u.id = t.created_by LEFT JOIN sys010files f ON f.id = t.result_file_id',
            ["t.kind = 'export'", 't.deleted_at IS NULL', $vw], $vb, 't.id DESC', $this->page());
        $this->render('sys012/exports/index', ['title' => t('menu.exports'), 'pg' => $pg]);
    }

    public function createAction()
    {
        $defs = [];
        foreach ($this->exportable() as $k => $e) {
            $defs[$k] = ['label' => $e->label(), 'cols' => array_filter($e->columns(), fn($c) => ($c['export'] ?? true) !== false), 'filters' => $e->filters()];
        }
        $this->render('sys012/exports/create', ['title' => t('io.new_export'), 'defs' => $defs, 'formats' => array_filter(Io::EXPORT_FORMATS, fn($f) => Io::formatAvailable($f))]);
    }

    public function runAction()
    {
        $e = $this->request->isPost() ? ($this->exportable()[(string) $this->post('entity')] ?? null) : null;
        $f = (string) $this->post('format');
        if (!$e || !in_array($f, Io::EXPORT_FORMATS, true) || !Io::formatAvailable($f)) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect('sys012/exports/create');
        }
        $cols = array_values(array_filter((array) ($_POST['cols'] ?? []), 'is_string'));
        $filters = [];
        foreach (array_keys($e->filters()) as $fk) {
            if (($v = trim((string) ($_POST['f_' . $fk] ?? ''))) !== '') {
                $filters[$fk] = $v;
            }
        }
        Logger::operation('view', 'export ' . $e->key() . ' ' . $f);
        $out = Jobs::export($e, $f, $cols, $filters);
        return $this->download($out['name'], $out['bytes'], $out['mime']);
    }

    public function viewAction($id = null)
    {
        $j = Jobs::load((int) $id);
        if (!$j || $j['kind'] !== 'export' || $j['deleted_at']) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys012/exports');
        }
        $this->render('sys012/exports/view', ['title' => t('io.export_job') . ' #' . $j['id'], 'j' => $j, 'e' => Io::entity((string) $j['entity']),
            'res' => $j['result_file_id'] ? Repo::find('sys010files', (int) $j['result_file_id'], true) : null, 'opt' => json_decode((string) $j['options'], true) ?: []]);
    }

    public function deleteAction()
    {
        $j = $this->request->isPost() ? Jobs::load((int) $this->request->getPost('id', 'int', 0)) : null;
        if ($j) {
            Logger::operation('delete', 'export job#' . $j['id']);
            Repo::softDelete('sys012jobs', (int) $j['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys012/exports');
    }
}
