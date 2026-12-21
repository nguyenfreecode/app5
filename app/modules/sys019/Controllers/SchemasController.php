<?php
declare(strict_types=1);

namespace App\Modules\Sys019\Controllers;

use App\Core\Ai\Docs;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Luoc do trich xuat theo loai tai lieu (hoa don, hop dong...). */
class SchemasController extends BaseController
{
    protected string $permFunc = 'schemas';
    protected array $actionPerm = ['save' => 'view'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $rows = Repo::all('SELECT * FROM sys019schemas WHERE deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY name');
        foreach ($rows as &$r) {
            $r['n'] = count((array) json_decode((string) $r['fields'], true));
        }
        $this->render('sys019/schemas/index', ['title' => t('menu.ai_schemas'), 'rows' => $rows, 'trash' => $trash, 'canAdd' => can('sys019.schemas.add'), 'canEdit' => can('sys019.schemas.edit'), 'canDel' => can('sys019.schemas.delete')]);
    }

    public function createAction()
    {
        $this->render('sys019/schemas/form', ['title' => t('ai.schema_new'), 'r' => ['id' => 0, 'code' => '', 'name' => '', 'keywords' => '', 'enabled' => 1], 'fieldsText' => "so_chung_tu | Số chứng từ | text | Số;No\nngay | Ngày | date | Ngày;Date\nso_tien | Số tiền | money | Tổng cộng;Total", 'types' => Docs::TYPES]);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys019schemas', (int) $id);
        if (!$r) {
            return $this->redirect('sys019/schemas');
        }
        $this->render('sys019/schemas/form', ['title' => $r['name'], 'r' => $r, 'fieldsText' => Docs::fieldsToText((array) json_decode((string) $r['fields'], true)), 'types' => Docs::TYPES]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys019/schemas');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys019schemas', $id) : null;
        if (($id && !$old) || ($old ? !can('sys019.schemas.edit') : !can('sys019.schemas.add'))) {
            return $this->redirect('sys019/schemas');
        }
        $back = $old ? 'sys019/schemas/edit/' . $id : 'sys019/schemas/create';
        $code = strtoupper((string) $this->post('code', ''));
        $name = mb_substr((string) $this->post('name', ''), 0, 100);
        if (!preg_match('/^[A-Z][A-Z0-9_]{1,39}$/', $code) || $name === '') {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($back);
        }
        if (Repo::val('SELECT COUNT(*) FROM sys019schemas WHERE code = ? AND id <> ?', [$code, $id])) {
            $this->flash('danger', t('ai.err.dup'));
            return $this->redirect($back);
        }
        [$fields, $err] = Docs::parseFields((string) $this->request->getPost('fields', null, ''));
        if (!$fields) {
            $this->flash('danger', t($err));
            return $this->redirect($back);
        }
        $d = ['code' => $code, 'name' => $name, 'keywords' => mb_substr((string) $this->post('keywords', ''), 0, 500) ?: null, 'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE), 'enabled' => $this->request->getPost('enabled') ? 1 : 0];
        Logger::operation($old ? 'update' : 'create', 'sys019schemas ' . $code);
        $old ? Repo::update('sys019schemas', $id, $d) : Repo::insert('sys019schemas', $d);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys019/schemas');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys019schemas', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r) {
            Logger::operation('delete', 'sys019schemas#' . $r['id']);
            Repo::softDelete('sys019schemas', (int) $r['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys019/schemas');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys019schemas', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($r && $r['deleted_at'] !== null) {
            Logger::operation('restore', 'sys019schemas#' . $r['id']);
            Repo::restore('sys019schemas', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys019/schemas?trash=1');
    }
}
