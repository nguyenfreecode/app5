<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CRUD chung: danh sach (tim kiem, phan trang, thung rac), them, sua, xoa mem, khoi phuc.
 * Controller con chi can khai bao $table, $permFunc, fields(), columns() va (tuy chon) cac hook.
 */
abstract class CrudController extends BaseController
{
    protected string $table = '';
    /** Tieu de (khoa dich) */
    protected string $titleKey = '';
    /** Cot dung cho o tim kiem nhanh */
    protected array $searchCols = [];
    protected string $orderBy = 'id DESC';
    /** Ma doi tuong truong tuy chinh (com_customfield) neu form nay ho tro. */
    protected string $cfEntity = '';

    /** @return array<int,array> name,label,type(text|textarea|select|checkbox|email|password|number|hidden),required,options,unique,nullable,help,readonly */
    abstract protected function fields(): array;

    /** @return array<int,array> name,label,type(text|date|datetime|status|bool|number|money|html),fn */
    abstract protected function columns(): array;

    // ---- Hook ----
    protected function scopeWhere(): array
    {
        return ['1=1', []];
    }

    protected function extraFilters(array &$where, array &$bind): void
    {
    }

    protected function selectSql(): string
    {
        return '*';
    }

    protected function fromSql(): string
    {
        return '`' . $this->table . '` t';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
    }

    protected function canDelete(array $row): ?string
    {
        return null;
    }

    protected function rowActions(array $row): string
    {
        return '';
    }

    protected function formVars(?array $row): array
    {
        return [];
    }

    protected function filtersHtml(): string
    {
        return '';
    }

    protected function formView(): string
    {
        return 'crud/form';
    }

    protected function indexView(): string
    {
        return 'crud/index';
    }

    protected function mod(): string
    {
        return $this->dispatcher->getModuleName();
    }

    protected function base(): string
    {
        return $this->mod() . '/' . $this->dispatcher->getControllerName();
    }

    protected function findScoped($id): ?array
    {
        $row = Repo::find($this->table, (int) $id, true);
        if (!$row) {
            return null;
        }
        [$w, $b] = $this->scopeWhere();
        $ok = Repo::val('SELECT COUNT(*) FROM ' . $this->fromSql() . ' WHERE t.id = ? AND ' . $w, array_merge([$row['id']], $b));
        return $ok ? $row : null;
    }

    // ---- Actions ----
    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        [$sw, $sb] = $this->scopeWhere();
        $where = [$sw, $trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = $sb;
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        if ($q !== '' && $this->searchCols) {
            $like = [];
            foreach ($this->searchCols as $c) {
                $like[] = "$c LIKE ?";
                $bind[] = '%' . Repo::likeEscape($q) . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }
        $this->extraFilters($where, $bind);
        $pg = Repo::page($this->selectSql(), $this->fromSql(), $where, $bind, $this->orderBy, $this->page());
        $this->render($this->indexView(), [
            'title' => t($this->titleKey), 'base' => $this->base(), 'module' => $this->mod(), 'func' => $this->permFunc,
            'columns' => $this->columns(), 'pg' => $pg, 'q' => $q, 'trash' => $trash,
            'rowActions' => fn(array $r) => $this->rowActions($r), 'filtersHtml' => $this->filtersHtml(),
        ] + $this->formVars(null));
    }

    public function createAction()
    {
        $this->showForm(null, []);
    }

    public function editAction($id = null)
    {
        $row = $this->findScoped($id);
        if (!$row || $row['deleted_at'] !== null) {
            return $this->notFound();
        }
        $this->showForm($row, $row);
    }

    protected function showForm(?array $row, array $values, array $errors = []): void
    {
        $cf = '';
        if ($this->cfEntity !== '') {
            $cf = \App\Core\CustomFields\CustomFields::render($this->cfEntity, (int) ($row['id'] ?? 0), $errors && isset($_POST['cf']) ? (array) $_POST['cf'] : null);
        }
        $fv = $this->formVars($row);
        if ($cf !== '') {
            $fv['extraFormHtml'] = ($fv['extraFormHtml'] ?? '') . $cf;
        }
        $this->render($this->formView(), [
            'title' => t($this->titleKey), 'base' => $this->base(), 'row' => $row, 'values' => $values, 'errors' => $errors,
            'fields' => $this->fields(),
        ] + $fv);
    }

    protected function notFound()
    {
        $this->flash('danger', t('msg.not_found'));
        return $this->redirect($this->base());
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect($this->base());
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? $this->findScoped($id) : null;
        if ($id && (!$old || $old['deleted_at'] !== null)) {
            return $this->notFound();
        }
        $data = [];
        $errors = [];
        foreach ($this->fields() as $f) {
            if (!empty($f['readonly']) && $old) {
                continue;
            }
            $n = $f['name'];
            $type = $f['type'] ?? 'text';
            if ($type === 'checkbox') {
                $data[$n] = $this->request->getPost($n) ? 1 : 0;
                continue;
            }
            $v = $this->post($n);
            if ($type === 'password') {
                if ($v === '' || $v === null) {
                    continue;
                }
            }
            if (($v === '' || $v === null)) {
                if (!empty($f['required']) && !($old && $type === 'password')) {
                    $errors[$n] = t('msg.required');
                }
                if (!empty($f['nullable']) || $type === 'select') {
                    $data[$n] = null;
                } elseif ($type === 'number') {
                    $data[$n] = $f['default'] ?? 0;   // cot so NOT NULL: dung gia tri mac dinh
                } else {
                    $data[$n] = '';
                }
                continue;
            }
            if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[$n] = t('msg.invalid_email');
            }
            if ($type === 'number' && !is_numeric($v)) {
                $errors[$n] = t('msg.invalid_number');
            }
            if ($type === 'select' && isset($f['options']) && !in_array((string) $v, array_map('strval', array_keys($f['options'])), true)) {
                $errors[$n] = t('msg.invalid_value');
            }
            if (!empty($f['unique']) && empty($errors[$n])) {
                $dup = Repo::val("SELECT id FROM `{$this->table}` WHERE `$n` = ? AND id <> ?", [$v, $id]);
                if ($dup) {
                    $errors[$n] = t('msg.duplicate');
                }
            }
            $data[$n] = $v;
        }
        if (!$errors && $this->cfEntity !== '') {
            [$cfErr] = \App\Core\CustomFields\CustomFields::validate($this->cfEntity, (array) ($_POST['cf'] ?? []));
            if ($cfErr) {
                $errors['_'] = implode('; ', $cfErr);
            }
        }
        if (!$errors) {
            $msg = $this->beforeSave($data, $old);
            if ($msg) {
                $errors['_'] = $msg;
            }
        }
        if ($errors) {
            $this->showForm($old, $_POST + ($old ?? []), $errors);
            return;
        }
        $this->persist($data, $id, $old);
        return $this->redirect($this->base());
    }

    protected function persist(array $data, int $id, ?array $old): void
    {
        // Operation Log truoc, de moi Data Change Log phat sinh sau do gan duoc operation_log_id
        Logger::operation($id ? 'update' : 'create', $this->table . ($id ? '#' . $id : ' (new)'));
        if ($id) {
            Repo::update($this->table, $id, $data);
            $this->afterSave($id, false, $data);
        } else {
            $id = Repo::insert($this->table, $data);
            $this->afterSave($id, true, $data);
        }
        if ($this->cfEntity !== '') {
            \App\Core\CustomFields\CustomFields::save($this->cfEntity, $id, (array) ($_POST['cf'] ?? []));
        }
        $this->flash('success', t('msg.saved'));
    }

    public function deleteAction()
    {
        $row = $this->request->isPost() ? $this->findScoped($this->request->getPost('id', 'int')) : null;
        if (!$row || $row['deleted_at'] !== null) {
            return $this->notFound();
        }
        if ($err = $this->canDelete($row)) {
            $this->flash('danger', $err);
            return $this->redirect($this->base());
        }
        Logger::operation('delete', $this->table . '#' . $row['id']);
        Repo::softDelete($this->table, (int) $row['id']);
        $this->flash('success', t('msg.deleted'));
        return $this->redirect($this->base());
    }

    public function restoreAction()
    {
        $row = $this->request->isPost() ? $this->findScoped($this->request->getPost('id', 'int')) : null;
        if (!$row || $row['deleted_at'] === null) {
            return $this->notFound();
        }
        Logger::operation('restore', $this->table . '#' . $row['id']);
        Repo::restore($this->table, (int) $row['id']);
        $this->flash('success', t('msg.restored'));
        return $this->redirect($this->base() . '?trash=1');
    }
}
