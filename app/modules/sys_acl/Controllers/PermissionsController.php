<?php
declare(strict_types=1);

namespace App\Modules\Sys_acl\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;

/** Danh muc quyen: module.chuc_nang.thao_tac. Nut "Dong bo" tu sinh quyen tu app/config/modules.php. */
class PermissionsController extends CrudController
{
    protected string $table = 'sys_acl_permissions';
    protected string $permFunc = 'permissions';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.permissions';
    protected array $searchCols = ['t.code', 't.name', 't.module', 't.function_code'];
    protected string $orderBy = 't.module, t.function_code, t.id';
    protected array $actionPerm = ['sync' => 'add'];

    private const ACTIONS = ['view', 'add', 'edit', 'delete', 'approve'];

    protected function fields(): array
    {
        $acts = [];
        foreach (self::ACTIONS as $a) {
            $acts[$a] = t('action.' . $a);
        }
        return [
            ['name' => 'module', 'label' => 'field.module', 'required' => true],
            ['name' => 'function_code', 'label' => 'field.function', 'required' => true],
            ['name' => 'action', 'label' => 'field.action', 'type' => 'select', 'required' => true, 'options' => $acts],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'module', 'label' => 'field.module'],
            ['name' => 'function_code', 'label' => 'field.function'],
            ['type' => 'html', 'label' => 'field.action', 'fn' => fn(array $r) => e(t('action.' . $r['action']))],
        ];
    }

    protected function filtersHtml(): string
    {
        if (!can('sys_acl.permissions.add')) {
            return '';
        }
        return csrf_field() . '<div class="col-auto"><button type="submit" formmethod="post" formaction="' . e(url('sys_acl/permissions/sync')) . '" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-repeat"></i> ' . e(t('common.sync_permissions')) . '</button></div>';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        foreach (['module', 'function_code'] as $k) {
            if (!preg_match('/^[a-z0-9_]{1,60}$/', (string) ($data[$k] ?? ''))) {
                return t('msg.invalid_value') . " ($k)";
            }
        }
        $data['code'] = $data['module'] . '.' . $data['function_code'] . '.' . $data['action'];
        $dup = Repo::val('SELECT id FROM sys_acl_permissions WHERE code = ? AND id <> ?', [$data['code'], $old['id'] ?? 0]);
        return $dup ? t('msg.duplicate') . ' (' . $data['code'] . ')' : null;
    }

    protected function canDelete(array $row): ?string
    {
        return Repo::val('SELECT COUNT(*) FROM sys_acl_role_permissions WHERE permission_id = ?', [$row['id']]) ? t('msg.permission_in_use') : null;
    }

    public function syncAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_acl/permissions');
        }
        $added = 0;
        Logger::operation('create', 'sync permissions');
        foreach (di('menu') as $mod => $m) {
            foreach ($m['items'] as $it) {
                foreach ($it['actions'] as $a) {
                    $code = "$mod.{$it['func']}.$a";
                    if (Repo::val('SELECT id FROM sys_acl_permissions WHERE code = ?', [$code])) {
                        continue;
                    }
                    Repo::insert($this->table, [
                        'module' => $mod, 'function_code' => $it['func'], 'action' => $a, 'code' => $code,
                        'name' => t($it['label']) . ' - ' . t('action.' . $a),
                    ]);
                    $added++;
                }
            }
        }
        $this->flash('success', t('msg.synced', ['n' => $added]));
        return $this->redirect('sys_acl/permissions');
    }
}
