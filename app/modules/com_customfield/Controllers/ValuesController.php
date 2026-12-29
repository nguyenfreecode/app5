<?php
declare(strict_types=1);

namespace App\Modules\Com_customfield\Controllers;

use App\Core\BaseController;
use App\Core\CustomFields\CustomFields;
use App\Core\Logger;
use App\Core\Repo;

/** Xem/nhap gia tri truong tuy chinh cho mot ban ghi bat ky cua cac doi tuong da dang ky. */
class ValuesController extends BaseController
{
    protected string $permFunc = 'values';
    protected array $actionPerm = ['save' => 'edit'];

    private function recordLabel(string $table, int $id): ?string
    {
        $row = Repo::find($table, $id);
        if (!$row) {
            return null;
        }
        foreach (['name', 'title', 'username', 'code'] as $c) {
            if (isset($row[$c]) && $row[$c] !== '') {
                return (string) $row[$c];
            }
        }
        return '#' . $id;
    }

    /** Quyen theo entity chua du: ban ghi cu the cung phai nam trong pham vi cua nguoi dung. */
    private function canRecord(string $entity, string $perm, int $id): bool
    {
        $acl = di('acl');
        if ($acl->isSuper()) {
            return true;
        }
        $scope = $acl->scope($perm);
        switch ($entity) {
            case 'users':
                $nodes = array_map(fn($r) => (int) $r['node_id'], Repo::all('SELECT node_id FROM sys_user_nodes WHERE user_id = ?', [$id]));
                return ($scope === null || array_intersect($nodes, $scope)) && $acl->canManageUser($id);
            case 'nodes':
                return $acl->canNode($perm, $id);
            case 'documents':
                $d = Repo::find('com_document_documents', $id);
                return $d && \App\Core\Documents::perms($d, (int) di('auth')->id())['edit'];
            case 'requests':
                $r = Repo::one('SELECT requester_id, node_id FROM sys_approval_requests WHERE id = ?', [$id]);
                return $r && ((int) $r['requester_id'] === (int) di('auth')->id() || ($r['node_id'] && $acl->canNode($perm, (int) $r['node_id'])));
            default: // du lieu dung chung: chi quyen khong gioi han don vi
                return $scope === null;
        }
    }

    public function indexAction()
    {
        $ents = CustomFields::entities();
        $entity = (string) $this->request->getQuery('entity', 'string', '');
        $id = (int) $this->request->getQuery('id', 'int', 0);
        $label = null;
        $html = '';
        $usable = [];
        foreach ($ents as $k => $e) {
            if (can($e[2]) && CustomFields::fields($k)) {
                $usable[$k] = $e;
            }
        }
        if ($entity !== '' && $id) {
            if (!isset($usable[$entity]) || !$this->canRecord($entity, $usable[$entity][2], $id)) {
                $this->flash('danger', t('msg.forbidden'));
                return $this->redirect('com_customfield/values');
            }
            $label = $this->recordLabel($ents[$entity][0], $id);
            if ($label === null) {
                $this->flash('danger', t('msg.not_found'));
                return $this->redirect('com_customfield/values?entity=' . $entity);
            }
            $html = CustomFields::render($entity, $id);
        }
        $this->render('com_customfield/values/index', ['title' => t('menu.cf_values'), 'ents' => $usable, 'entity' => $entity, 'id' => $id, 'label' => $label, 'html' => $html, 'canEdit' => can('com_customfield.values.edit')]);
    }

    public function saveAction()
    {
        $ents = CustomFields::entities();
        $entity = (string) $this->request->getPost('entity', 'string', '');
        $id = (int) $this->request->getPost('id', 'int', 0);
        if (!$this->request->isPost() || !isset($ents[$entity]) || !can($ents[$entity][2]) || !$this->canRecord($entity, $ents[$entity][2], $id) || $this->recordLabel($ents[$entity][0], $id) === null) {
            return $this->redirect('com_customfield/values');
        }
        [$err] = CustomFields::validate($entity, (array) $this->request->getPost('cf', null, []));
        if ($err) {
            $this->flash('danger', implode('; ', $err));
        } else {
            Logger::operation('update', 'com_customfield values ' . $entity . '#' . $id);
            CustomFields::save($entity, $id, (array) $this->request->getPost('cf', null, []));
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('com_customfield/values?entity=' . $entity . '&id=' . $id);
    }
}
