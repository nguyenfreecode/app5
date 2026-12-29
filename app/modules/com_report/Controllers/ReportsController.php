<?php
declare(strict_types=1);

namespace App\Modules\Com_report\Controllers;

use App\Core\BaseController;
use App\Core\Io\Pdf;
use App\Core\Io\Xlsx;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Report\Report;

/** Mau bao cao dung chung: thiet ke, chay (loc/nhom/thong ke), xuat Excel/PDF/CSV/JSON. */
class ReportsController extends BaseController
{
    protected string $permFunc = 'reports';
    protected array $actionPerm = ['save' => 'view', 'copy' => 'add', 'run' => 'view', 'export' => 'view'];

    private function uid(): int
    {
        return (int) di('auth')->id();
    }

    public function indexAction()
    {
        $uid = $this->uid();
        $trash = (bool) $this->request->getQuery('trash', 'int', 0) && can('com_report.reports.delete');
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $cat = trim((string) $this->request->getQuery('category', 'string', ''));
        $ds = (string) $this->request->getQuery('dataset', 'string', '');
        [$vs, $vb] = Report::visibleTemplatesSql($uid);
        $where = [$trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL', $vs];
        $b = $vb;
        if ($trash && !di('acl')->isSuper()) {
            $where[] = 't.owner_id = ?';
            $b[] = $uid;
        }
        if ($q !== '') {
            $where[] = '(t.name LIKE ? OR t.code LIKE ? OR t.description LIKE ?)';
            $l = '%' . Repo::likeEscape($q) . '%';
            array_push($b, $l, $l, $l);
        }
        if ($cat !== '') {
            $where[] = 't.category = ?';
            $b[] = $cat;
        }
        if (isset(Report::datasets()[$ds])) {
            $where[] = 't.dataset = ?';
            $b[] = $ds;
        }
        $pg = Repo::page('t.*, u.username AS owner_name', 'com_report_templates t LEFT JOIN sys_user_users u ON u.id = t.owner_id', $where, $b, 't.category, t.name', $this->page());
        $allowed = Report::allowedDatasets();
        foreach ($pg['rows'] as &$r) {
            $r['can_run'] = $r['status'] === 'active' && isset($allowed[$r['dataset']]);
            $r['can_manage'] = Report::canManage($r, $uid);
        }
        unset($r);
        $cats = array_column(Repo::all("SELECT DISTINCT category FROM com_report_templates WHERE deleted_at IS NULL AND category IS NOT NULL AND category <> '' ORDER BY category"), 'category');
        $this->render('com_report/reports/index', ['title' => t('menu.rpt_reports'), 'pg' => $pg, 'q' => $q, 'cat' => $cat, 'ds' => $ds, 'cats' => $cats, 'trash' => $trash, 'datasets' => Report::datasets(),
            'canAdd' => can('com_report.reports.add') && $allowed, 'canEdit' => can('com_report.reports.edit'), 'canDel' => can('com_report.reports.delete')]);
    }

    /* ---------- thiet ke ---------- */

    private function designer(?array $tpl, string $ds)
    {
        $allowed = Report::allowedDatasets();
        if (!isset($allowed[$ds])) {
            $ds = (string) array_key_first($allowed);
        }
        if ($ds === '') {
            $this->flash('danger', t('rpt.err.no_dataset'));
            return $this->redirect('com_report/reports');
        }
        $roles = Repo::all("SELECT id, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");
        $sel = $tpl ? array_map('intval', array_column(Repo::all('SELECT role_id FROM com_report_access WHERE template_id = ?', [$tpl['id']]), 'role_id')) : [];
        $this->render('com_report/reports/form', ['title' => $tpl ? (string) $tpl['name'] : t('rpt.new'), 't' => $tpl, 'ds' => $ds, 'allowed' => $allowed, 'fields' => Report::datasets()[$ds]['fields'],
            'def' => $tpl ? Report::def($tpl) : Report::emptyDef(), 'roles' => $roles, 'selRoles' => $sel, 'ops' => Report::OPS, 'aggs' => Report::AGG]);
    }

    public function createAction()
    {
        return $this->designer(null, (string) $this->request->getQuery('ds', 'string', ''));
    }

    public function editAction($id = null)
    {
        $t = Repo::find('com_report_templates', (int) $id);
        if (!$t || !Report::canManage($t, $this->uid())) {
            return $this->redirect('com_report/reports');
        }
        return $this->designer($t, (string) $t['dataset']);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('com_report/reports');
        }
        $uid = $this->uid();
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('com_report_templates', $id) : null;
        if ($id && (!$old || !Report::canManage($old, $uid))) {
            return $this->redirect('com_report/reports');
        }
        if ($old ? !can('com_report.reports.edit') : !can('com_report.reports.add')) {
            return $this->redirect('com_report/reports');
        }
        $ds = $old ? (string) $old['dataset'] : (string) $this->post('dataset', '');
        $back = $old ? 'com_report/reports/edit/' . $id : 'com_report/reports/create?ds=' . rawurlencode($ds);
        if (!isset(Report::allowedDatasets()[$ds])) {
            $this->flash('danger', t('rpt.err.dataset'));
            return $this->redirect('com_report/reports');
        }
        $code = strtoupper((string) $this->post('code', ''));
        $name = mb_substr((string) $this->post('name', ''), 0, 150);
        if (!preg_match('/^[A-Z0-9][A-Z0-9_.-]{1,39}$/', $code) || $name === '') {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($back);
        }
        if (Repo::val('SELECT COUNT(*) FROM com_report_templates WHERE code = ? AND id <> ?', [$code, $id])) {
            $this->flash('danger', t('rpt.err.dup'));
            return $this->redirect($back);
        }
        [$def, $err] = Report::normalize($ds, $this->request->getPost());
        if (!$def) {
            $this->flash('danger', t($err));
            return $this->redirect($back);
        }
        $vis = in_array($this->post('visibility'), ['private', 'roles', 'all'], true) ? $this->post('visibility') : 'private';
        $d = ['code' => $code, 'name' => $name, 'category' => mb_substr((string) $this->post('category', ''), 0, 60) ?: null, 'description' => mb_substr((string) $this->post('description', ''), 0, 500) ?: null,
            'dataset' => $ds, 'definition' => json_encode($def, JSON_UNESCAPED_UNICODE), 'visibility' => $vis, 'cache_ttl' => max(0, min(86400, (int) $this->post('cache_ttl', 0))),
            'status' => $this->post('status') === 'inactive' ? 'inactive' : 'active'];
        Repo::tx(function () use ($old, $d, $uid, $vis, &$id) {
            if ($old) {
                Logger::operation('update', 'com_report_templates#' . $id);
                Repo::update('com_report_templates', $id, $d);
            } else {
                Logger::operation('create', 'com_report_templates ' . $d['code']);
                $id = Repo::insert('com_report_templates', $d + ['owner_id' => $uid]);
            }
            Repo::exec('DELETE FROM com_report_access WHERE template_id = ?', [$id]);
            if ($vis === 'roles') {
                foreach (array_unique(array_map('intval', (array) $this->request->getPost('roles', null, []))) as $rid) {
                    if ($rid > 0 && Repo::val('SELECT COUNT(*) FROM sys_acl_roles WHERE id = ? AND deleted_at IS NULL', [$rid])) {
                        Repo::exec('INSERT INTO com_report_access (template_id, role_id) VALUES (?, ?)', [$id, $rid]);
                    }
                }
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_report/reports');
    }

    public function copyAction()
    {
        $t = $this->request->isPost() ? Repo::find('com_report_templates', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($t && Report::canRun($t, $this->uid())) {
            $n = 2;
            do {
                $code = mb_substr($t['code'], 0, 34) . '-C' . $n++;
            } while (Repo::val('SELECT COUNT(*) FROM com_report_templates WHERE code = ?', [$code]));
            Logger::operation('create', 'com_report_templates copy of #' . $t['id']);
            Repo::insert('com_report_templates', ['code' => $code, 'name' => mb_substr($t['name'] . ' (copy)', 0, 150), 'category' => $t['category'], 'description' => $t['description'], 'dataset' => $t['dataset'],
                'definition' => $t['definition'], 'visibility' => 'private', 'cache_ttl' => $t['cache_ttl'], 'owner_id' => $this->uid(), 'status' => 'active']);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('com_report/reports');
    }

    public function deleteAction()
    {
        $t = $this->request->isPost() ? Repo::find('com_report_templates', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($t && Report::canManage($t, $this->uid())) {
            Logger::operation('delete', 'com_report_templates#' . $t['id']);
            Repo::softDelete('com_report_templates', (int) $t['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('com_report/reports');
    }

    public function restoreAction()
    {
        $t = $this->request->isPost() ? Repo::find('com_report_templates', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($t && $t['deleted_at'] !== null && Report::canManage($t, $this->uid())) {
            Logger::operation('restore', 'com_report_templates#' . $t['id']);
            Repo::restore('com_report_templates', (int) $t['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com_report/reports?trash=1');
    }

    /* ---------- chay / xuat ---------- */

    private function params(): array
    {
        $p = [];
        foreach ($this->request->getQuery() as $k => $v) {
            if (preg_match('/^f\d{1,2}b?$/', (string) $k) && is_string($v)) {
                $p[$k] = mb_substr(trim($v), 0, 200);
            }
        }
        return $p;
    }

    private function load($id): ?array
    {
        $t = Repo::find('com_report_templates', (int) $id);
        return $t && Report::canRun($t, $this->uid()) ? $t : null;
    }

    public function runAction($id = null)
    {
        $t = $this->load($id);
        if (!$t) {
            $this->flash('danger', t('rpt.err.denied'));
            return $this->redirect('com_report/reports');
        }
        $uid = $this->uid();
        $def = Report::def($t);
        $params = $this->params();
        $ask = Report::askFilters($def);
        $res = null;
        $err = null;
        $page = $this->page();
        $go = $this->request->getQuery('go') !== null || !$ask; // co bo loc hoi truoc -> cho nguoi dung nhap roi bam chay
        if ($go) {
            try {
                $res = Report::run($t, $params, $uid, max(100, (int) Report::setting('max_rows', '5000')), (bool) $this->request->getQuery('refresh', 'int', 0));
            } catch (\Throwable $e) {
                $err = $e->getMessage();
                error_log('[com_report] ' . $err);
            }
            if ($page <= 1) {
                Report::logRun($t, $uid, $params, 'view', $res, $err);
            }
        }
        $per = (int) di('config')['per_page'];
        $rows = $res['rows'] ?? [];
        $total = count($rows);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($page, $pages);
        $pg = ['rows' => array_slice($rows, ($page - 1) * $per, $per), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
        $this->render('com_report/reports/run', ['title' => (string) $t['name'], 't' => $t, 'def' => $def, 'ask' => $ask, 'params' => $params, 'res' => $res, 'err' => $err, 'pg' => $pg,
            'fields' => Report::datasets()[$t['dataset']]['fields'], 'summary' => Report::isSummary($def), 'canExport' => can('com_report.reports.view')]);
    }

    public function exportAction($id = null)
    {
        $t = $this->load($id);
        $fmt = (string) $this->request->getQuery('fmt', 'string', 'xlsx');
        if (!$t || !in_array($fmt, ['xlsx', 'pdf', 'csv', 'json'], true)) {
            return $this->redirect('com_report/reports');
        }
        $uid = $this->uid();
        $params = $this->params();
        try {
            $res = Report::run($t, $params, $uid, max(100, (int) Report::setting('export_max', '50000')), true);
        } catch (\Throwable $e) {
            Report::logRun($t, $uid, $params, $fmt, null, $e->getMessage());
            $this->flash('danger', t('rpt.err.run'));
            return $this->redirect('com_report/reports/run/' . $t['id']);
        }
        Report::logRun($t, $uid, $params, $fmt, $res);
        Logger::operation('view', 'com_report export ' . $fmt . ' #' . $t['id']);
        $cols = $res['cols'];
        $labels = array_column($cols, 1);
        $matrix = array_map(fn($r) => array_map(fn($v, $i) => Report::fmt($v, $cols[$i]), $r, array_keys($r)), $res['rows']);
        if ($res['total'] !== null) {
            $tr = array_fill(0, count($cols), '');
            $tr[0] = t('rpt.total');
            foreach ($res['total'] as $i => $v) {
                $tr[$i] = $v === null ? '' : Report::fmt($v, $cols[$i]);
            }
            $totalRow = $tr;
        }
        $base = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $t['code']) . '_' . date('Ymd_His');
        switch ($fmt) {
            case 'xlsx':
                if (!Xlsx::available()) {
                    $this->flash('danger', t('rpt.err.zip'));
                    return $this->redirect('com_report/reports/run/' . $t['id']);
                }
                $rows = $res['rows'];
                if (isset($totalRow)) {
                    $rows[] = array_map(fn($v, $i) => ($res['total'][$i] ?? null) ?? ($i === 0 ? t('rpt.total') : null), array_keys($cols), array_keys($cols));
                }
                return $this->download($base . '.xlsx', Xlsx::write($labels, $rows, array_map(fn($c) => $c[3] ? 'number' : 'text', $cols), (string) $t['name']), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            case 'pdf':
                $hdr = array_map(fn($l, $c) => Pdf::supports($l) ? $l : $c[0], $labels, $cols);
                $pm = $matrix;
                if (isset($totalRow)) {
                    $pm[] = $totalRow;
                }
                return $this->download($base . '.pdf', Pdf::table((string) $t['name'], $hdr, $pm, date('Y-m-d H:i') . ' · ' . (string) (di('auth')->user()['username'] ?? '') . ' · ' . count($res['rows']) . ($res['truncated'] ? '+' : '')), 'application/pdf');
            case 'json':
                $o = array_map(fn($r) => array_combine($labels, array_map(fn($v) => $v, $r)), $res['rows']);
                return $this->download($base . '.json', json_encode(['report' => $t['name'], 'generated_at' => date('c'), 'rows' => $o], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'application/json');
            default:
                $h = fopen('php://temp', 'r+');
                fputcsv($h, $labels, ',', '"', '');
                foreach ($matrix as $r) {
                    fputcsv($h, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r), ',', '"', '');
                }
                if (isset($totalRow)) {
                    fputcsv($h, $totalRow, ',', '"', '');
                }
                rewind($h);
                return $this->download($base . '.csv', "\xEF\xBB\xBF" . stream_get_contents($h), 'text/csv');
        }
    }
}
