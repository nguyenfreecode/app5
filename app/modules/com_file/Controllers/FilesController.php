<?php
declare(strict_types=1);

namespace App\Modules\Com_file\Controllers;

use App\Core\Access;
use App\Core\Approvers;
use App\Core\BaseController;
use App\Core\Files;
use App\Core\Logger;
use App\Core\Repo;

/** Kho tap tin: tai len (nhieu tep), xem, sua thong tin, chia se, xoa mem / khoi phuc, nhat ky truy cap. */
class FilesController extends BaseController
{
    protected string $permFunc = 'files';
    protected array $actionPerm = ['upload' => 'add', 'save' => 'edit', 'share' => 'edit', 'unshare' => 'edit'];

    private function me(): int
    {
        return (int) di('auth')->id();
    }

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0) && can('com_file.files.delete');
        [$vw, $vb] = Files::visibleSql($this->me());
        $where = [$vw, $trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = $vb;
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $l = '%' . Repo::likeEscape($q) . '%';
            $where[] = '(t.original_name LIKE ? OR t.title LIKE ? OR t.description LIKE ?)';
            array_push($bind, $l, $l, $l);
        }
        if ($tid = (int) $this->request->getQuery('type', 'int', 0)) {
            $where[] = 't.type_id = ?';
            $bind[] = $tid;
        }
        $scope = (string) $this->request->getQuery('scope', 'string', '');
        if ($scope === 'mine') {
            $where[] = 't.owner_id = ?';
            $bind[] = $this->me();
        } elseif ($scope === 'attach') {
            $where[] = 't.ref_type IS NOT NULL';
        } elseif ($scope === 'repo') {
            $where[] = 't.ref_type IS NULL';
        }
        $pg = Repo::page('t.*, ty.name AS type_name, u.username AS owner_name, n.code AS node_code',
            'com_file_files t LEFT JOIN com_file_types ty ON ty.id = t.type_id LEFT JOIN sys_user_users u ON u.id = t.owner_id LEFT JOIN sys_org_nodes n ON n.id = t.node_id',
            $where, $bind, 't.id DESC', $this->page());
        $this->render('com_file/files/index', [
            'title' => t('menu.files'), 'pg' => $pg, 'q' => $q, 'tid' => $tid, 'scope' => $scope, 'trash' => $trash,
            'types' => Repo::all('SELECT id, name FROM com_file_types WHERE deleted_at IS NULL ORDER BY name'),
        ]);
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

    public function createAction()
    {
        $types = Repo::all("SELECT * FROM com_file_types WHERE status = 'active' AND deleted_at IS NULL ORDER BY name");
        $this->render('com_file/files/upload', ['title' => t('fl.upload'), 'nodes' => $this->nodeOptions('com_file.files.add'), 'types' => $types, 'max' => Files::fmt(Files::maxUploadBytes())]);
    }

    /** @return array<int,array> cac tep trong $_FILES[files] */
    public static function incoming(string $field = 'files'): array
    {
        $out = [];
        $f = $_FILES[$field] ?? null;
        if (!$f) {
            return $out;
        }
        if (is_array($f['name'])) {
            foreach ($f['name'] as $i => $n) {
                if ((int) $f['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                    $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $f['error'][$i]];
                }
            }
        } elseif ((int) $f['error'] !== UPLOAD_ERR_NO_FILE) {
            $out[] = $f;
        }
        return $out;
    }

    public function uploadAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('com_file/files');
        }
        $node = (int) $this->request->getPost('node_id', 'int', 0);
        $vis = in_array($this->post('visibility'), ['private', 'node', 'all'], true) ? $this->post('visibility') : 'private';
        if (!$node || !di('acl')->canNode('com_file.files.add', $node)) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('com_file/files/create');
        }
        $uploads = self::incoming();
        if (!$uploads) {
            $this->flash('danger', t('fl.err.no_file'));
            return $this->redirect('com_file/files/create');
        }
        Logger::operation('create', 'upload ' . count($uploads) . ' file(s)');
        $ok = 0;
        $last = 0;
        foreach ($uploads as $u) {
            try {
                $last = Files::store($u, ['node_id' => $node, 'visibility' => $vis, 'description' => $this->post('description') ?: null]);
                $ok++;
            } catch (\RuntimeException $e) {
                $this->flash('danger', Files::cleanName((string) $u['name']) . ': ' . $e->getMessage());
            }
        }
        if ($ok) {
            $this->flash('success', t('fl.uploaded', ['n' => (string) $ok]));
        }
        return $this->redirect($ok === 1 ? 'com_file/files/view/' . $last : 'com_file/files');
    }

    private function load($id, string $need = 'view', bool $withDeleted = false): ?array
    {
        $f = Repo::find('com_file_files', (int) $id, $withDeleted);
        return $f && Files::can($f, $need) ? $f : null;
    }

    public function viewAction($id = null)
    {
        $f = $this->load($id, 'view', true);
        if (!$f || ($f['deleted_at'] && !can('com_file.files.delete'))) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('com_file/files');
        }
        $lvl = Files::level($f);
        $acl = $logs = [];
        if ($lvl >= 3) {
            $acl = Repo::all('SELECT * FROM com_file_acl WHERE file_id = ? ORDER BY id', [$f['id']]);
            $logs = Repo::all('SELECT l.*, u.username FROM com_file_access_logs l LEFT JOIN sys_user_users u ON u.id = l.user_id WHERE l.file_id = ? ORDER BY l.id DESC LIMIT 30', [$f['id']]);
        }
        $meta = Repo::one('SELECT ty.name AS type_name, u.username AS owner_name, n.code AS node_code, n.name AS node_name FROM com_file_files t LEFT JOIN com_file_types ty ON ty.id = t.type_id LEFT JOIN sys_user_users u ON u.id = t.owner_id LEFT JOIN sys_org_nodes n ON n.id = t.node_id WHERE t.id = ?', [$f['id']]);
        $this->render('com_file/files/view', ['title' => $f['title'] ?: $f['original_name'], 'f' => $f + $meta, 'lvl' => $lvl, 'acl' => $acl, 'logs' => $logs,
            'subjects' => Approvers::options(), 'canDelete' => can('com_file.files.delete') && $lvl >= 3, 'canEdit' => can('com_file.files.edit') && $lvl >= 3]);
    }

    public function editAction($id = null)
    {
        $f = $this->load($id, 'manage');
        if (!$f || $f['deleted_at']) {
            return $this->redirect('com_file/files');
        }
        $this->render('com_file/files/edit', ['title' => t('common.edit'), 'f' => $f, 'nodes' => $this->nodeOptions('com_file.files.edit')]);
    }

    public function saveAction()
    {
        $f = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int'), 'manage') : null;
        if (!$f || $f['deleted_at']) {
            return $this->redirect('com_file/files');
        }
        $vis = in_array($this->post('visibility'), ['private', 'node', 'all'], true) ? $this->post('visibility') : $f['visibility'];
        $node = (int) $this->request->getPost('node_id', 'int', 0) ?: null;
        if ($node && $node !== (int) $f['node_id'] && !di('acl')->canNode('com_file.files.edit', $node)) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('com_file/files/edit/' . $f['id']);
        }
        Logger::operation('update', 'file#' . $f['id'] . ' metadata');
        Repo::update('com_file_files', $f['id'], ['title' => $this->post('title') ? mb_substr((string) $this->post('title'), 0, 200) : null,
            'description' => $this->post('description') ? mb_substr((string) $this->post('description'), 0, 500) : null, 'visibility' => $vis, 'node_id' => $node ?: $f['node_id']]);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_file/files/view/' . $f['id']);
    }

    public function shareAction()
    {
        $f = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int'), 'manage') : null;
        if (!$f || $f['deleted_at']) {
            return $this->redirect('com_file/files');
        }
        $type = (string) $this->post('subject_type');
        $sid = (int) $this->request->getPost('subject_' . $type, 'int', 0);
        $lvl = (string) $this->post('level');
        if (!in_array($type, ['user', 'role', 'node'], true) || !in_array($lvl, ['view', 'download', 'manage'], true) || !$sid || !Access::validSubject($type, $sid)) {
            $this->flash('danger', t('msg.invalid_value'));
        } elseif ($lvl === 'manage' && !di('acl')->isSuper() && (int) $f['owner_id'] !== $this->me() && Files::level($f) < 3) {
            $this->flash('danger', t('msg.forbidden'));
        } else {
            Logger::operation('create', "share file#{$f['id']} $type#$sid $lvl");
            Repo::exec('INSERT INTO com_file_acl (file_id, subject_type, subject_id, level, created_at, created_by) VALUES (?,?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE level = VALUES(level)', [$f['id'], $type, $sid, $lvl, Repo::now(), $this->me()]);
            Files::log((int) $f['id'], 'share');
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('com_file/files/view/' . $f['id']);
    }

    public function unshareAction()
    {
        $f = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int'), 'manage') : null;
        if ($f) {
            Logger::operation('delete', 'unshare file#' . $f['id']);
            Repo::exec('DELETE FROM com_file_acl WHERE file_id = ? AND id = ?', [$f['id'], (int) $this->request->getPost('acl_id', 'int')]);
            Files::log((int) $f['id'], 'share');
            return $this->redirect('com_file/files/view/' . $f['id']);
        }
        return $this->redirect('com_file/files');
    }

    public function deleteAction()
    {
        $f = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int'), 'manage') : null;
        if ($f && !$f['deleted_at']) {
            Logger::operation('delete', 'delete file#' . $f['id']);
            Repo::softDelete('com_file_files', $f['id']);
            Files::log((int) $f['id'], 'delete');
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('com_file/files');
    }

    public function restoreAction()
    {
        $f = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int'), 'manage', true) : null;
        if ($f && $f['deleted_at']) {
            Logger::operation('update', 'restore file#' . $f['id']);
            Repo::restore('com_file_files', $f['id']);
            Files::log((int) $f['id'], 'restore');
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com_file/files?trash=1');
    }
}
