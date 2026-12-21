<?php
declare(strict_types=1);

namespace App\Modules\Sys023\Controllers;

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
            if (!isset($usable[$entity])) {
                $this->flash('danger', t('msg.forbidden'));
                return $this->redirect('sys023/values');
            }
            $label = $this->recordLabel($ents[$entity][0], $id);
            if ($label === null) {
                $this->flash('danger', t('msg.not_found'));
                return $this->redirect('sys023/values?entity=' . $entity);
            }
            $html = CustomFields::render($entity, $id);
        }
        $this->render('sys023/values/index', ['title' => t('menu.cf_values'), 'ents' => $usable, 'entity' => $entity, 'id' => $id, 'label' => $label, 'html' => $html, 'canEdit' => can('sys023.values.edit')]);
    }

    public function saveAction()
    {
        $ents = CustomFields::entities();
        $entity = (string) $this->request->getPost('entity', 'string', '');
        $id = (int) $this->request->getPost('id', 'int', 0);
        if (!$this->request->isPost() || !isset($ents[$entity]) || !can($ents[$entity][2]) || $this->recordLabel($ents[$entity][0], $id) === null) {
            return $this->redirect('sys023/values');
        }
        [$err] = CustomFields::validate($entity, (array) $this->request->getPost('cf', null, []));
        if ($err) {
            $this->flash('danger', implode('; ', $err));
        } else {
            Logger::operation('update', 'sys023 values ' . $entity . '#' . $id);
            CustomFields::save($entity, $id, (array) $this->request->getPost('cf', null, []));
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys023/values?entity=' . $entity . '&id=' . $id);
    }
}
