<?php
declare(strict_types=1);

namespace App\Modules\Sys_integration\Controllers;

use App\Core\CrudController;
use App\Core\Integration\Integ;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Secret;

/** Ket noi he thong ngoai (REST). Khoa/mat khau duoc ma hoa, khong hien thi lai. */
class ConnectionsController extends CrudController
{
    protected string $table = 'sys_integration_connections';
    protected string $permFunc = 'connections';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.int_connections';
    protected array $searchCols = ['t.code', 't.name', 't.base_url'];
    protected string $orderBy = 't.code';
    protected array $actionPerm = ['test' => 'edit'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true, 'readonly' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'base_url', 'label' => 'int.base_url', 'required' => true, 'help' => 'int.base_url_hint'],
            ['name' => 'auth_type', 'label' => 'int.auth_type', 'type' => 'select', 'required' => true, 'default' => 'none', 'options' => ['none' => t('int.auth.none'), 'basic' => 'Basic', 'bearer' => 'Bearer token', 'apikey' => 'API key (header)']],
            ['name' => 'auth_user', 'label' => 'field.username', 'nullable' => true],
            ['name' => 'secret', 'label' => 'int.secret', 'type' => 'password', 'help' => 'int.secret_hint'],
            ['name' => 'api_key_header', 'label' => 'int.key_header', 'nullable' => true, 'help' => 'int.key_header_hint'],
            ['name' => 'headers', 'label' => 'int.headers', 'type' => 'textarea', 'nullable' => true, 'help' => 'int.headers_hint'],
            ['name' => 'timeout_s', 'label' => 'int.timeout', 'type' => 'number', 'default' => 20],
            ['name' => 'verify_ssl', 'label' => 'int.verify_ssl', 'type' => 'checkbox'],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'checkbox'],
            ['name' => 'note', 'label' => 'field.note', 'nullable' => true],
        ];
    }

    protected function showForm(?array $row, array $values, array $errors = []): void
    {
        if (!$row) {
            $values += ['verify_ssl' => 1, 'enabled' => 1];
        }
        parent::showForm($row, $values, $errors);
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'], ['name' => 'base_url', 'label' => 'int.base_url'],
            ['type' => 'html', 'label' => 'int.auth_type', 'fn' => fn(array $r) => e($r['auth_type']) . ($r['secret_enc'] ? ' <i class="bi bi-key" title="' . e(t('int.has_secret')) . '"></i>' : '')],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'bool'],
            ['type' => 'html', 'label' => 'ai.last_test', 'fn' => fn(array $r) => $r['last_test_at'] === null ? '—' : '<span class="badge text-bg-' . ($r['last_test_ok'] ? 'success' : 'danger') . '" title="' . e((string) $r['last_test_msg']) . '">' . e(fmt_datetime($r['last_test_at'])) . '</span>'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!$old && !preg_match('/^[A-Za-z0-9_.\-]{2,40}$/', (string) ($data['code'] ?? ''))) {
            return t('msg.invalid_value') . ' (code)';
        }
        try {
            Integ::checkUrl((string) $data['base_url']);
        } catch (\Throwable $e) {
            return Integ::errText($e);
        }
        $data['timeout_s'] = max(3, min(300, (int) $data['timeout_s']));
        if (array_key_exists('secret', $data)) {
            $data['secret_enc'] = Secret::encrypt((string) $data['secret']);
            unset($data['secret']);
        }
        if ($data['auth_type'] === 'none') {
            $data['secret_enc'] = null;
        }
        if ($old && $data['base_url'] !== $old['base_url'] && !isset($data['secret_enc'])) {
            $data['secret_enc'] = null; // doi dia chi: bat buoc nhap lai khoa (khong gui khoa cu cho may moi)
        }
        return null;
    }

    protected function rowActions(array $row): string
    {
        if (!can('sys_integration.connections.edit')) {
            return '';
        }
        return '<form method="post" action="' . e(url('sys_integration/connections/test')) . '" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '"><button class="btn btn-sm btn-outline-secondary" title="' . e(t('ai.test')) . '"><i class="bi bi-plug"></i></button></form> ';
    }

    protected function canDelete(array $row): ?string
    {
        return Repo::val('SELECT COUNT(*) FROM sys_integration_jobs WHERE connection_id = ? AND deleted_at IS NULL', [$row['id']]) ? t('int.err.in_use') : null;
    }

    public function testAction()
    {
        $c = $this->request->isPost() ? Repo::find('sys_integration_connections', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$c) {
            return $this->notFound();
        }
        Logger::operation('update', 'sys_integration_connections#' . $c['id'] . ' test');
        [$ok, $msg] = Integ::test($c);
        $this->flash($ok ? 'success' : 'danger', ($ok ? t('ai.test_ok') : t('ai.test_fail')) . ': ' . $msg);
        return $this->redirect('sys_integration/connections');
    }
}
