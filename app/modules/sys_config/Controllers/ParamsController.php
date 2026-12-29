<?php
declare(strict_types=1);

namespace App\Modules\Sys_config\Controllers;

use App\Core\Config;
use App\Core\CrudController;
use App\Modules\Sys_config\Svc;

/**
 * Danh muc tham so. Tham so he thong (is_system) do ma nguon khai bao: chi duoc doi mac dinh
 * (tham so cau noi thi khong doi gi - gioi han cua no la cua module goc).
 */
class ParamsController extends CrudController
{
    protected string $table = 'sys_config_params';
    protected string $permFunc = 'params';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.sys_config_params';
    protected array $searchCols = ['t.param_key', 't.name', 't.module'];
    protected string $orderBy = 't.module, t.sort_order, t.param_key';

    protected function fields(): array
    {
        $types = [];
        foreach (['text', 'int', 'bool', 'select'] as $k) {
            $types[$k] = t('sys_config.type.' . $k);
        }
        return [
            ['name' => 'param_key', 'label' => 'sys_config.f.key', 'required' => true, 'unique' => true, 'readonly' => true, 'help' => 'sys_config.f.key_h'],
            ['name' => 'module', 'label' => 'field.module', 'required' => true, 'help' => 'sys_config.f.module_h'],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'data_type', 'label' => 'sys_config.f.type', 'type' => 'select', 'required' => true, 'options' => $types],
            ['name' => 'default_value', 'label' => 'sys_config.f.default', 'nullable' => true],
            ['name' => 'options', 'label' => 'sys_config.f.options', 'type' => 'textarea', 'nullable' => true, 'help' => 'sys_config.f.options_h'],
            ['name' => 'min_value', 'label' => 'sys_config.f.min', 'type' => 'number', 'nullable' => true],
            ['name' => 'max_value', 'label' => 'sys_config.f.max', 'type' => 'number', 'nullable' => true],
            ['name' => 'allow_system', 'label' => 'sys_config.scope.system', 'type' => 'checkbox'],
            ['name' => 'allow_company', 'label' => 'sys_config.scope.company', 'type' => 'checkbox'],
            ['name' => 'allow_branch', 'label' => 'sys_config.scope.branch', 'type' => 'checkbox'],
            ['name' => 'allow_user', 'label' => 'sys_config.scope.user', 'type' => 'checkbox'],
            ['name' => 'user_editable', 'label' => 'sys_config.f.user_editable', 'type' => 'checkbox'],
            ['name' => 'sort_order', 'label' => 'sys_config.f.sort', 'type' => 'number', 'default' => 0],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'param_key', 'label' => 'sys_config.f.key'],
            ['type' => 'html', 'label' => 'field.name', 'fn' => fn(array $r) => e(Svc::label($r))],
            ['type' => 'html', 'label' => 'field.module', 'fn' => fn(array $r) => e(Svc::moduleLabel($r['module']))],
            ['type' => 'html', 'label' => 'sys_config.f.type', 'fn' => fn(array $r) => e(t('sys_config.type.' . $r['data_type']))],
            ['name' => 'default_value', 'label' => 'sys_config.f.default'],
            ['type' => 'html', 'label' => 'sys_config.f.scopes', 'fn' => function (array $r) {
                $h = '';
                foreach (Svc::SCOPES as $s) {
                    if ((int) $r['allow_' . $s]) {
                        $h .= '<span class="badge text-bg-secondary me-1">' . e(t('sys_config.scope.' . $s)) . '</span>';
                    }
                }
                return $h . ((int) $r['is_system'] ? '<span class="badge text-bg-info">' . e(t('sys_config.system_param')) . '</span>' : '');
            }],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if ($old && (int) $old['is_system']) {
            if ((int) $old['is_bridge']) {
                return t('sys_config.err.system');
            }
            $default = $data['default_value'] ?? null;
            if ($default !== null) {
                try {
                    $default = Svc::validate($old, (string) $default);
                } catch (\InvalidArgumentException $e) {
                    return t('msg.invalid_value') . ': ' . $e->getMessage();
                }
            }
            $data = ['default_value' => $default];
            return null;
        }
        $key = (string) ($data['param_key'] ?? $old['param_key'] ?? '');
        if (!preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $key) || mb_strlen($key) > 80) {
            return t('msg.invalid_value') . ' (' . t('sys_config.f.key') . ')';
        }
        if (!preg_match('/^(core|[a-z]{3}\d{3}|sys_[a-z]+)$/', (string) $data['module'])) {
            return t('msg.invalid_value') . ' (' . t('field.module') . ')';
        }
        if (!$data['allow_system'] && !$data['allow_company'] && !$data['allow_branch'] && !$data['allow_user']) {
            return t('sys_config.err.no_scope');
        }
        if ($data['data_type'] === 'select' && !Svc::options($data)) {
            return t('msg.required') . ' (' . t('sys_config.f.options') . ')';
        }
        if ($data['default_value'] !== null) {
            try {
                $data['default_value'] = Svc::validate($data + ['label_key' => null], (string) $data['default_value']);
            } catch (\InvalidArgumentException $e) {
                return t('msg.invalid_value') . ': ' . t('sys_config.f.default');
            }
        }
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        Config::flush();
    }

    protected function canDelete(array $row): ?string
    {
        return (int) $row['is_system'] ? t('sys_config.err.system') : null;
    }
}
