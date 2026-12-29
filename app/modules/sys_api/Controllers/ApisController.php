<?php
declare(strict_types=1);

namespace App\Modules\Sys_api\Controllers;

use App\Core\CrudController;
use App\Core\Report\Report;
use App\Core\Repo;

/** Danh sach API va phien ban; moi API mo mot nguon du lieu (dataset) theo quyen cua nguoi dung gan voi key. */
class ApisController extends CrudController
{
    protected string $table = 'sys_api_apis';
    protected string $permFunc = 'apis';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.api_apis';
    protected array $searchCols = ['t.code', 't.name', 't.dataset'];
    protected string $orderBy = 't.code, t.version';

    protected function fields(): array
    {
        $ds = [];
        foreach (Report::datasets() as $k => $d) {
            $ds[$k] = t($d['label']) . ' (' . $k . ')';
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'readonly' => true, 'help' => 'api.code_hint'],
            ['name' => 'version', 'label' => 'api.version', 'required' => true, 'default' => 'v1', 'readonly' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'dataset', 'label' => 'rpt.dataset', 'type' => 'select', 'required' => true, 'options' => $ds],
            ['name' => 'allowed_fields', 'label' => 'api.allowed_fields', 'nullable' => true, 'help' => 'api.allowed_fields_hint'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'default' => 'active', 'options' => ['active' => t('api.st.active'), 'deprecated' => t('api.st.deprecated'), 'disabled' => t('api.st.disabled')]],
            ['name' => 'max_page_size', 'label' => 'api.max_page', 'type' => 'number', 'default' => 100],
            ['name' => 'description', 'label' => 'field.note', 'nullable' => true],
        ];
    }

    protected function columns(): array
    {
        return [
            ['type' => 'html', 'label' => 'api.endpoint', 'fn' => fn(array $r) => '<code>sys_api/gateway/data/' . e($r['version']) . '/' . e($r['code']) . '</code>'],
            ['name' => 'name', 'label' => 'field.name'], ['name' => 'dataset', 'label' => 'rpt.dataset'],
            ['type' => 'html', 'label' => 'field.status', 'fn' => fn(array $r) => '<span class="badge text-bg-' . ['active' => 'success', 'deprecated' => 'warning', 'disabled' => 'secondary'][$r['status']] . '">' . e(t('api.st.' . $r['status'])) . '</span>'],
            ['name' => 'max_page_size', 'label' => 'api.max_page'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!$old) {
            if (!preg_match('/^[a-z][a-z0-9_]{1,39}$/', (string) ($data['code'] ?? '')) || !preg_match('/^v[0-9]{1,3}$/', (string) ($data['version'] ?? ''))) {
                return t('msg.invalid_value') . ' (code/version)';
            }
            if (Repo::val('SELECT COUNT(*) FROM sys_api_apis WHERE code = ? AND version = ?', [$data['code'], $data['version']])) {
                return t('msg.duplicate');
            }
        }
        $ds = Report::datasets()[$data['dataset']] ?? null;
        if (!$ds) {
            return t('msg.invalid_value');
        }
        $f = array_values(array_filter(array_map('trim', explode(',', (string) ($data['allowed_fields'] ?? '')))));
        $bad = array_diff($f, array_keys($ds['fields']));
        if ($bad) {
            return t('api.err.fields') . ': ' . implode(', ', $bad);
        }
        $data['allowed_fields'] = $f ? implode(',', $f) : null;
        $data['max_page_size'] = max(1, min(1000, (int) $data['max_page_size']));
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        return null;
    }
}
