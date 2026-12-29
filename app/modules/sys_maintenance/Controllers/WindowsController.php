<?php
declare(strict_types=1);

namespace App\Modules\Sys_maintenance\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Maint\Maint;
use App\Core\Repo;

/** Lich bao tri / nang cap: thong bao truoc, chan truy cap nguoi dung thuong trong khung gio (quan tri toi cao van vao duoc). */
class WindowsController extends CrudController
{
    protected string $table = 'sys_maintenance_windows';
    protected string $permFunc = 'windows';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.mt_windows';
    protected array $searchCols = ['t.title', 't.message'];
    protected string $orderBy = 't.starts_at DESC';
    protected array $actionPerm = ['cancel' => 'edit'];

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'field.title', 'required' => true],
            ['name' => 'kind', 'label' => 'mt.kind', 'type' => 'select', 'required' => true, 'default' => 'maintenance', 'options' => ['maintenance' => t('mt.kind.maintenance'), 'upgrade' => t('mt.kind.upgrade'), 'other' => t('mt.kind.other')]],
            ['name' => 'mode', 'label' => 'mt.mode', 'type' => 'select', 'required' => true, 'default' => 'block', 'options' => ['block' => t('mt.mode.block'), 'notice' => t('mt.mode.notice')], 'help' => 'mt.mode_hint'],
            ['name' => 'starts_at', 'label' => 'mt.starts', 'required' => true, 'help' => 'sch.run_at_hint'],
            ['name' => 'ends_at', 'label' => 'mt.ends', 'required' => true],
            ['name' => 'message', 'label' => 'mt.message', 'nullable' => true],
            ['name' => 'version', 'label' => 'mt.version', 'nullable' => true, 'help' => 'mt.version_hint'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'title', 'label' => 'field.title'],
            ['type' => 'html', 'label' => 'mt.kind', 'fn' => fn(array $r) => e(t('mt.kind.' . $r['kind'])) . ($r['version'] ? ' <code>' . e($r['version']) . '</code>' : '')],
            ['type' => 'html', 'label' => 'mt.mode', 'fn' => fn(array $r) => '<span class="badge text-bg-' . ($r['mode'] === 'block' ? 'danger' : 'info') . '">' . e(t('mt.mode.' . $r['mode'])) . '</span>'],
            ['type' => 'html', 'label' => 'mt.period', 'fn' => fn(array $r) => '<small>' . e(fmt_datetime($r['starts_at'])) . ' → ' . e(fmt_datetime($r['ends_at'])) . '</small>'],
            ['type' => 'html', 'label' => 'field.status', 'fn' => fn(array $r) => '<span class="badge text-bg-' . ['scheduled' => 'info', 'active' => 'danger', 'done' => 'success', 'cancelled' => 'secondary'][$r['status']] . '">' . e(t('mt.st.' . $r['status'])) . '</span>' . ($r['check_result'] ? '<br><small class="text-muted">' . e(mb_substr($r['check_result'], 0, 60)) . '</small>' : '')],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $s = strtotime((string) $data['starts_at']);
        $e = strtotime((string) $data['ends_at']);
        if (!$s || !$e) {
            return t('sch.err.run_at');
        }
        if ($e <= $s) {
            return t('mt.err.range');
        }
        if ($old && in_array($old['status'], ['done', 'cancelled'], true)) {
            return t('mt.err.closed');
        }
        $data['starts_at'] = date('Y-m-d H:i:s', $s);
        $data['ends_at'] = date('Y-m-d H:i:s', $e);
        $data['notified'] = 0;
        $data['status'] = 'scheduled';
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        Maint::forget();
        Maint::tick();
    }

    protected function rowActions(array $row): string
    {
        if (!can('sys_maintenance.windows.edit') || !in_array($row['status'], ['scheduled', 'active'], true)) {
            return '';
        }
        return '<form method="post" action="' . e(url('sys_maintenance/windows/cancel')) . '" class="d-inline" data-confirm="' . e(t('mt.cancel_confirm')) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><button class="btn btn-sm btn-outline-warning" title="' . e(t('mt.cancel')) . '"><i class="bi bi-x-octagon"></i></button></form> ';
    }

    public function cancelAction()
    {
        $w = $this->request->isPost() ? Repo::find('sys_maintenance_windows', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($w && in_array($w['status'], ['scheduled', 'active'], true)) {
            Logger::operation('update', 'sys_maintenance_windows#' . $w['id'] . ' cancel');
            Repo::exec("UPDATE sys_maintenance_windows SET status = 'cancelled' WHERE id = ?", [$w['id']]);
            Maint::log((int) $w['id'], 'maintenance', $w['title'] . ' — ' . t('mt.st.cancelled'), 'warning');
            Maint::forget();
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_maintenance/windows');
    }
}
