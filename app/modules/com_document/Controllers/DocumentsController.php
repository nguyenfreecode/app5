<?php
declare(strict_types=1);

namespace App\Modules\Com_document\Controllers;

use App\Core\Access;
use App\Core\Approvers;
use App\Core\BaseController;
use App\Core\Documents;
use App\Core\Files;
use App\Core\Logger;
use App\Core\Notify;
use App\Core\Repo;
use App\Modules\Com_file\Controllers\FilesController;

/**
 * Tai lieu: soan thao / tai tep len, phien ban, lich su, phan loai & tim kiem, chia se, trinh duyet.
 * Chi can dang nhap (permFunc rong): quyen cu the tinh theo tung tai lieu bang Documents::perms (RBAC + chu so huu + chia se + muc mat).
 */
class DocumentsController extends BaseController
{
    protected string $permFunc = '';

    private function me(): int
    {
        return (int) di('auth')->id();
    }

    private function nodeOptions(string $perm): array
    {
        [$sw, $sb] = di('acl')->scopeSql($perm, 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return $nodes;
    }

    private function categoryOptions(): array
    {
        $o = [];
        foreach (Repo::all("SELECT id, code, name FROM com_document_categories WHERE deleted_at IS NULL AND status = 'active' ORDER BY code") as $c) {
            $o[$c['id']] = $c['code'] . ' · ' . $c['name'];
        }
        return $o;
    }

    /** Tai lieu + quyen; null neu khong co quyen xem (khong tiet lo su ton tai). */
    private function load($id, bool $withDeleted = false): ?array
    {
        $d = Repo::find('com_document_documents', (int) $id, $withDeleted);
        if (!$d) {
            return null;
        }
        $p = Documents::perms($d, $this->me());
        if (!$p['view'] || ($d['deleted_at'] && !$p['delete'])) {
            return null;
        }
        $d['_p'] = $p;
        return $d;
    }

    private function deny(string $to = 'com_document/documents')
    {
        $this->flash('danger', t('msg.not_found'));
        return $this->redirect($to);
    }

    private function need(?array $d, string $perm, string $back = 'com_document/documents')
    {
        if (!$d) {
            return $this->deny($back);
        }
        if (!$d['_p'][$perm]) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('com_document/documents/view/' . $d['id']);
        }
        return null;
    }

    public function indexAction()
    {
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $trash = (bool) $this->request->getQuery('trash', 'int', 0) && can('com_document.documents.delete');
        [$vw, $vb] = Documents::visibleSql($this->me());
        $where = [$vw, $trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = $vb;
        if ($q !== '') {
            $l = '%' . Repo::likeEscape($q) . '%';
            $where[] = '(t.title LIKE ? OR t.doc_no LIKE ? OR t.tags LIKE ? OR t.description LIKE ? OR EXISTS (SELECT 1 FROM com_document_versions v WHERE v.id = t.current_version_id AND v.body LIKE ?))';
            array_push($bind, $l, $l, $l, $l, $l);
        }
        $cat = (int) $this->request->getQuery('category', 'int', 0);
        if ($cat) {
            $ids = [$cat];
            for ($i = 0; $i < 6; $i++) { // gom danh muc con
                [$ph, $b] = Repo::in($ids);
                $ids = array_unique(array_merge($ids, array_map('intval', array_column(Repo::all("SELECT id FROM com_document_categories WHERE parent_id IN ($ph)", $b), 'id'))));
            }
            [$ph, $b] = Repo::in($ids);
            $where[] = "t.category_id IN ($ph)";
            $bind = array_merge($bind, $b);
        }
        foreach (['status' => Documents::STATUS, 'confidentiality' => Documents::CONF] as $k => $allowed) {
            $v = (string) $this->request->getQuery($k, 'string', '');
            if (in_array($v, $allowed, true)) {
                $where[] = "t.$k = ?";
                $bind[] = $v;
            }
        }
        if ($this->request->getQuery('scope', 'string', '') === 'mine') {
            $where[] = 't.owner_id = ?';
            $bind[] = $this->me();
        }
        if ($tag = trim((string) $this->request->getQuery('tag', 'string', ''))) {
            $where[] = 'FIND_IN_SET(?, REPLACE(t.tags, \', \', \',\'))';
            $bind[] = $tag;
        }
        $pg = Repo::page('t.*, c.name AS cat_name, u.username AS owner_name, n.code AS node_code',
            'com_document_documents t LEFT JOIN com_document_categories c ON c.id = t.category_id LEFT JOIN sys_user_users u ON u.id = t.owner_id LEFT JOIN sys_org_nodes n ON n.id = t.node_id',
            $where, $bind, 't.id DESC', $this->page());
        $this->render('com_document/documents/index', ['title' => t('menu.documents'), 'pg' => $pg, 'q' => $q, 'trash' => $trash, 'cats' => $this->categoryOptions()]);
    }

    private function formVars(array $extra = []): array
    {
        return $extra + ['cats' => $this->categoryOptions(), 'nodes' => $this->nodeOptions('com_document.documents.add'), 'max' => Files::fmt(Files::maxUploadBytes())];
    }

    public function createAction()
    {
        if (!can('com_document.documents.add')) {
            return $this->forward403();
        }
        $this->render('com_document/documents/form', $this->formVars(['title' => t('dc.new'), 'd' => null, 'v' => []]));
    }

    private function forward403()
    {
        $this->response->setStatusCode(403, 'Forbidden');
        $this->render('partials/403');
        return null;
    }

    /** Doc truong thong tin chung tu form. @return array{0:array,1:?string} */
    private function meta(?array $old): array
    {
        $d = [
            'title' => (string) $this->post('title'), 'category_id' => (int) $this->post('category_id', 0) ?: null,
            'node_id' => (int) $this->post('node_id', 0), 'description' => (string) $this->post('description') ?: null,
            'confidentiality' => (string) $this->post('confidentiality'),
            'effective_date' => (string) $this->post('effective_date') ?: null, 'expiry_date' => (string) $this->post('expiry_date') ?: null,
        ];
        $tags = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->post('tags'))))));
        $d['tags'] = $tags ? mb_substr(implode(', ', $tags), 0, 255) : null;
        $err = null;
        if ($d['title'] === '' || mb_strlen($d['title']) > 250) {
            $err = t('msg.required') . ' (' . t('field.title') . ')';
        } elseif (!in_array($d['confidentiality'], Documents::CONF, true)) {
            $err = t('msg.invalid_value') . ' (' . t('dc.confidentiality') . ')';
        } elseif ($d['category_id'] && !Repo::val("SELECT COUNT(*) FROM com_document_categories WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$d['category_id']])) {
            $err = t('msg.invalid_value') . ' (' . t('field.category') . ')';
        } else {
            foreach (['effective_date', 'expiry_date'] as $k) {
                if ($d[$k] && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d[$k])) {
                    $err = t('msg.invalid_value') . ' (' . t('dc.' . $k) . ')';
                }
            }
            if (!$err && $d['effective_date'] && $d['expiry_date'] && $d['expiry_date'] < $d['effective_date']) {
                $err = t('dc.err.dates');
            }
        }
        $perm = $old ? 'com_document.documents.edit' : 'com_document.documents.add';
        if (!$err && !($old && (int) $old['node_id'] === $d['node_id'] && $old['_p']['edit']) && !($d['node_id'] && di('acl')->canNode($perm, $d['node_id']))
            && !($old && (int) $old['owner_id'] === $this->me() && (int) $old['node_id'] === $d['node_id'])) {
            $err = t('msg.forbidden');
        }
        return [$d, $err];
    }

    public function saveAction()
    {
        if (!$this->request->isPost() || !can('com_document.documents.add')) {
            return $this->redirect('com_document/documents');
        }
        [$d, $err] = $this->meta(null);
        $up = FilesController::incoming('file')[0] ?? null;
        $body = (string) $this->request->getPost('body', null, '');
        if (!$err && $body === '' && !$up) {
            $err = t('dc.err.content_required');
        }
        if (!$err && mb_strlen($body) > 1000000) {
            $err = t('dc.err.too_long');
        }
        if (!$err) {
            Logger::operation('create', 'document ' . $d['title']);
            try {
                $id = Documents::create($d + ['body' => $body, 'change_note' => (string) $this->post('change_note')], $up);
                $this->flash('success', t('msg.saved'));
                return $this->redirect('com_document/documents/view/' . $id);
            } catch (\RuntimeException $e) {
                $err = $e->getMessage();
            }
        }
        $this->flash('danger', $err);
        $this->render('com_document/documents/form', $this->formVars(['title' => t('dc.new'), 'd' => $d, 'v' => ['body' => $body, 'change_note' => $this->post('change_note')]]));
    }

    public function viewAction($id = null)
    {
        $d = $this->load($id, true);
        if (!$d) {
            return $this->deny();
        }
        $ver = null;
        $vid = (int) $this->request->getQuery('v', 'int', 0);
        if ($vid) {
            $ver = Repo::one('SELECT * FROM com_document_versions WHERE id = ? AND document_id = ?', [$vid, $d['id']]);
        }
        $ver ??= Repo::one('SELECT * FROM com_document_versions WHERE id = ?', [$d['current_version_id']]);
        $versions = Repo::all('SELECT v.id, v.version_no, v.title, v.change_note, v.created_at, v.file_id, u.username FROM com_document_versions v LEFT JOIN sys_user_users u ON u.id = v.created_by WHERE v.document_id = ? ORDER BY v.version_no DESC', [$d['id']]);
        $file = $ver && $ver['file_id'] ? Repo::find('com_file_files', (int) $ver['file_id'], true) : null;
        $p = $d['_p'];
        $this->render('com_document/documents/view', [
            'title' => $d['title'], 'd' => $d + Repo::one('SELECT (SELECT name FROM com_document_categories WHERE id = ?) AS cat_name, (SELECT username FROM sys_user_users WHERE id = ?) AS owner_name, (SELECT CONCAT(code, \' · \', name) FROM sys_org_nodes WHERE id = ?) AS node_name, (SELECT username FROM sys_user_users WHERE id = ?) AS reviewer_name', [$d['category_id'], $d['owner_id'], $d['node_id'], $d['reviewed_by']]),
            'ver' => $ver, 'versions' => $versions, 'file' => $file, 'p' => $p, 'isCurrent' => $ver && (int) $ver['id'] === (int) $d['current_version_id'],
            'hist' => Repo::all('SELECT h.*, u.username FROM com_document_history h LEFT JOIN sys_user_users u ON u.id = h.user_id WHERE h.document_id = ? ORDER BY h.id DESC LIMIT 100', [$d['id']]),
            'acl' => $p['share'] ? Repo::all('SELECT * FROM com_document_acl WHERE document_id = ? ORDER BY id', [$d['id']]) : [],
            'subjects' => $p['share'] ? Approvers::options() : [],
        ]);
        if ($file) {
            Files::log((int) $file['id'], 'view');
        }
    }

    public function editAction($id = null)
    {
        $d = $this->load($id);
        if ($r = $this->need($d, 'edit')) {
            return $r;
        }
        $nodes = $this->nodeOptions('com_document.documents.edit');
        $nodes += $this->nodeOptions('com_document.documents.add');
        if (!isset($nodes[$d['node_id']])) {
            $nodes[$d['node_id']] = (string) Repo::val("SELECT CONCAT(code, ' · ', name) FROM sys_org_nodes WHERE id = ?", [$d['node_id']]);
        }
        $this->render('com_document/documents/meta', ['title' => t('common.edit'), 'd' => $d, 'cats' => $this->categoryOptions(), 'nodes' => $nodes]);
    }

    public function updateAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'edit'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        [$n, $err] = $this->meta($d);
        if ($err) {
            $this->flash('danger', $err);
            return $this->redirect('com_document/documents/edit/' . $d['id']);
        }
        $ch = [];
        foreach ($n as $k => $v) {
            if ((string) $d[$k] !== (string) $v) {
                $ch[$k] = [$d[$k], $v];
            }
        }
        Logger::operation('update', 'document #' . $d['id']);
        if ($ch) {
            Repo::tx(function () use ($d, $n, $ch) {
                $upd = $n;
                if (isset($ch['title'])) { // tieu de hien hanh doi theo; giu nguyen phien ban cu
                    $upd['title'] = $n['title'];
                }
                if (in_array($d['status'], ['approved', 'in_review'], true) && array_diff(array_keys($ch), ['tags', 'description'])) {
                    $upd += ['status' => 'draft', 'reviewed_by' => null, 'reviewed_at' => null, 'submitted_at' => null];
                    $ch['status'] = [$d['status'], 'draft'];
                }
                Repo::update('com_document_documents', $d['id'], $upd);
                Documents::history((int) $d['id'], 'edit', null, null, $ch);
            });
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }

    public function versionAction($id = null)
    {
        $d = $this->load($id);
        if ($r = $this->need($d, 'edit')) {
            return $r;
        }
        $cur = Repo::one('SELECT * FROM com_document_versions WHERE id = ?', [$d['current_version_id']]);
        $this->render('com_document/documents/version', ['title' => t('dc.new_version'), 'd' => $d, 'cur' => $cur, 'max' => Files::fmt(Files::maxUploadBytes())]);
    }

    public function addversionAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'edit'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        $title = (string) $this->post('title') ?: $d['title'];
        $body = (string) $this->request->getPost('body', null, '');
        $up = FilesController::incoming('file')[0] ?? null;
        if ($body === '' && !$up) {
            $this->flash('danger', t('dc.err.content_required'));
            return $this->redirect('com_document/documents/version/' . $d['id']);
        }
        Logger::operation('update', 'document version #' . $d['id']);
        try {
            Repo::tx(fn() => Documents::addVersion((int) $d['id'], mb_substr($title, 0, 250), $body, $up, (string) $this->post('change_note')));
            $this->flash('success', t('dc.version_added'));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('com_document/documents/version/' . $d['id']);
        }
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }

    public function restoreversionAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'edit'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        Logger::operation('update', 'document restore version #' . $d['id']);
        try {
            Documents::restoreVersion((int) $d['id'], (int) $this->request->getPost('version_id', 'int', 0));
            $this->flash('success', t('dc.version_added'));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }

    /** Trinh duyet / duyet / tu choi / luu tru / mo lai. */
    public function workflowAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || !$d) {
            return $this->redirect('com_document/documents');
        }
        $do = (string) $this->post('do');
        $comment = mb_substr((string) $this->post('comment'), 0, 500);
        $p = $d['_p'];
        $s = $d['status'];
        $ok = match ($do) {
            'submit' => $s === 'draft' && $p['edit'] && $d['current_version_id'],
            'approve' => $s === 'in_review' && $p['approve'],
            'reject' => $s === 'in_review' && $p['approve'],
            'archive' => in_array($s, ['approved', 'draft'], true) && ($p['approve'] || $p['edit']),
            'reopen' => in_array($s, ['approved', 'archived'], true) && $p['edit'] || ($s === 'archived' && $p['approve']),
            default => false,
        };
        if (!$ok) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('com_document/documents/view/' . $d['id']);
        }
        if ($do === 'reject' && $comment === '') {
            $this->flash('danger', t('dc.err.comment_required'));
            return $this->redirect('com_document/documents/view/' . $d['id']);
        }
        Logger::operation('update', "document $do #" . $d['id']);
        $to = ['submit' => 'in_review', 'approve' => 'approved', 'reject' => 'draft', 'archive' => 'archived', 'reopen' => 'draft'][$do];
        Documents::setStatus($d, $to, $comment);
        $link = 'com_document/documents/view/' . $d['id'];
        $params = ['title' => $d['title'], 'user' => (string) (di('auth')->user()['username'] ?? '')];
        if ($do === 'submit') {
            Notify::event(Documents::approvers($d), 'dc.n_submit', $params, ['category' => 'approval', 'link' => $link, 'ref_type' => 'com_document_documents', 'ref_id' => (int) $d['id'], 'source' => 'com_document']);
        } elseif (in_array($do, ['approve', 'reject'], true) && (int) $d['owner_id'] !== $this->me()) {
            Notify::event([(int) $d['owner_id']], 'dc.n_' . $do, $params + ['comment' => $comment], ['category' => 'result', 'level' => $do === 'approve' ? 'success' : 'warning', 'link' => $link, 'ref_type' => 'com_document_documents', 'ref_id' => (int) $d['id'], 'source' => 'com_document']);
        }
        $this->flash('success', t('dc.done.' . $do));
        return $this->redirect($link);
    }

    public function shareAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'share'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        $type = (string) $this->post('subject_type');
        $sid = (int) $this->request->getPost('subject_' . $type, 'int', 0);
        if (!in_array($type, ['user', 'role', 'node'], true) || !Access::validSubject($type, $sid)) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect('com_document/documents/view/' . $d['id']);
        }
        $flags = ['can_edit' => (int) !empty($_POST['can_edit']), 'can_share' => (int) !empty($_POST['can_share']), 'can_approve' => (int) !empty($_POST['can_approve'])];
        Logger::operation('update', 'document share #' . $d['id']);
        $ex = Repo::one('SELECT id FROM com_document_acl WHERE document_id = ? AND subject_type = ? AND subject_id = ?', [$d['id'], $type, $sid]);
        if ($ex) {
            Repo::update('com_document_acl', $ex['id'], $flags, false);
        } else {
            Repo::insert('com_document_acl', ['document_id' => $d['id'], 'subject_type' => $type, 'subject_id' => $sid] + $flags);
        }
        Documents::history((int) $d['id'], 'share', null, $type . ':' . Approvers::label($type, $sid), $flags);
        if ($type === 'user' && $sid !== $this->me()) {
            Notify::event([$sid], 'dc.n_share', ['title' => $d['title']], ['category' => 'business', 'link' => 'com_document/documents/view/' . $d['id'], 'ref_type' => 'com_document_documents', 'ref_id' => (int) $d['id'], 'source' => 'com_document']);
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }

    public function unshareAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'share'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        $a = Repo::one('SELECT * FROM com_document_acl WHERE id = ? AND document_id = ?', [(int) $this->request->getPost('acl_id', 'int', 0), $d['id']]);
        if ($a) {
            Logger::operation('update', 'document unshare #' . $d['id']);
            Repo::exec('DELETE FROM com_document_acl WHERE id = ?', [$a['id']]);
            Logger::data('com_document_acl', (int) $a['id'], 'delete', $a, null);
            Documents::history((int) $d['id'], 'unshare', null, $a['subject_type'] . ':' . Approvers::label($a['subject_type'], (int) $a['subject_id']));
        }
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }

    public function deleteAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0));
        if (!$this->request->isPost() || ($r = $this->need($d, 'delete'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        Logger::operation('delete', 'document #' . $d['id']);
        Repo::softDelete('com_document_documents', $d['id']);
        Documents::history((int) $d['id'], 'delete');
        $this->flash('success', t('msg.deleted'));
        return $this->redirect('com_document/documents');
    }

    public function restoreAction()
    {
        $d = $this->load($this->request->getPost('id', 'int', 0), true);
        if (!$this->request->isPost() || ($r = $this->need($d, 'delete'))) {
            return $r ?? $this->redirect('com_document/documents');
        }
        Logger::operation('restore', 'document #' . $d['id']);
        Repo::restore('com_document_documents', $d['id']);
        Documents::history((int) $d['id'], 'restore');
        $this->flash('success', t('msg.restored'));
        return $this->redirect('com_document/documents/view/' . $d['id']);
    }
}
