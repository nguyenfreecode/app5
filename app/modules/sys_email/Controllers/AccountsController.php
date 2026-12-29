<?php
declare(strict_types=1);

namespace App\Modules\Sys_email\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Mail\Mail;
use App\Core\Repo;
use App\Core\Secret;

/** Cau hinh may chu SMTP / tai khoan gui email. Mat khau duoc ma hoa, khong hien thi lai. */
class AccountsController extends CrudController
{
    protected string $table = 'sys_email_accounts';
    protected string $permFunc = 'accounts';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.mail_accounts';
    protected array $searchCols = ['t.code', 't.name', 't.host', 't.from_email'];
    protected string $orderBy = 't.is_default DESC, t.code';
    protected array $actionPerm = ['test' => 'edit'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'driver', 'label' => 'ml.driver', 'type' => 'select', 'required' => true, 'default' => 'smtp', 'options' => ['smtp' => t('ml.driver.smtp'), 'log' => t('ml.driver.log')], 'help' => 'help.ml_driver'],
            ['name' => 'host', 'label' => 'ml.host', 'nullable' => true],
            ['name' => 'port', 'label' => 'ml.port', 'type' => 'number', 'default' => 25],
            ['name' => 'encryption', 'label' => 'ml.encryption', 'type' => 'select', 'required' => true, 'default' => 'none', 'options' => ['none' => t('ml.enc.none'), 'ssl' => 'SSL/TLS (465)', 'tls' => 'STARTTLS (587)']],
            ['name' => 'username', 'label' => 'field.username', 'nullable' => true],
            ['name' => 'password', 'label' => 'field.password', 'type' => 'password', 'help' => 'help.ml_password'],
            ['name' => 'from_email', 'label' => 'ml.from_email', 'type' => 'email', 'required' => true],
            ['name' => 'from_name', 'label' => 'ml.from_name', 'nullable' => true],
            ['name' => 'reply_to', 'label' => 'ml.reply_to', 'type' => 'email', 'nullable' => true],
            ['name' => 'timeout_sec', 'label' => 'ml.timeout', 'type' => 'number', 'default' => 15],
            ['name' => 'daily_limit', 'label' => 'ml.daily_limit', 'type' => 'number', 'default' => 0, 'help' => 'help.ml_daily_limit'],
            ['name' => 'is_default', 'label' => 'ml.is_default', 'type' => 'checkbox'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'default' => 'active', 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')]],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'ml.server', 'fn' => fn(array $r) => $r['driver'] === 'log' ? '<span class="badge text-bg-secondary">' . e(t('ml.driver.log')) . '</span>' : e($r['host'] . ':' . $r['port'] . ' · ' . $r['encryption'])],
            ['name' => 'from_email', 'label' => 'ml.from_email'],
            ['name' => 'is_default', 'label' => 'ml.is_default', 'type' => 'bool'],
            ['type' => 'html', 'label' => 'ml.last_test', 'fn' => fn(array $r) => $r['last_test_at'] === null ? '—' : '<span class="badge text-bg-' . ($r['last_test_ok'] ? 'success' : 'danger') . '" title="' . e((string) $r['last_test_message']) . '">' . e(fmt_datetime($r['last_test_at'])) . '</span>'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,30}$/', (string) $data['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        if ($data['driver'] === 'smtp') {
            if (empty($data['host']) || !preg_match('/^[A-Za-z0-9.\-]{1,190}$/', (string) $data['host'])) {
                return t('msg.invalid_value') . ' (host)';
            }
            $p = (int) $data['port'];
            if ($p < 1 || $p > 65535) {
                return t('msg.invalid_value') . ' (port)';
            }
        }
        $data['timeout_sec'] = max(3, min(120, (int) $data['timeout_sec']));
        $data['daily_limit'] = max(0, (int) $data['daily_limit']);
        if (array_key_exists('password', $data)) {
            $data['password_enc'] = Secret::encrypt((string) $data['password']);
            unset($data['password']);
        }
        if ($old && ($data['host'] ?? null) !== $old['host'] && !isset($data['password_enc'])) {
            $data['password_enc'] = null; // doi may chu: bat buoc nhap lai mat khau (tranh gui thong tin dang nhap cho may la)
        }
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        if (!empty($data['is_default'])) {
            Repo::exec('UPDATE sys_email_accounts SET is_default = 0 WHERE id <> ?', [$id]);
        } elseif (!Repo::val('SELECT COUNT(*) FROM sys_email_accounts WHERE is_default = 1 AND deleted_at IS NULL')) {
            Repo::exec('UPDATE sys_email_accounts SET is_default = 1 WHERE id = ?', [$id]);
        }
    }

    protected function canDelete(array $row): ?string
    {
        return Repo::val("SELECT COUNT(*) FROM sys_email_accounts WHERE id <> ? AND status = 'active' AND deleted_at IS NULL", [$row['id']]) ? null : t('ml.err.last_account');
    }

    protected function rowActions(array $row): string
    {
        if (!can('sys_email.accounts.edit')) {
            return '';
        }
        return '<form method="post" action="' . e(url('sys_email/accounts/test')) . '" class="d-inline-flex gap-1">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '">'
            . '<input type="email" name="to" class="form-control form-control-sm" style="width:150px" placeholder="' . e(t('ml.test_to')) . '"><button class="btn btn-sm btn-outline-primary" title="' . e(t('ml.test')) . '"><i class="bi bi-plug"></i></button></form>';
    }

    public function testAction()
    {
        $a = $this->request->isPost() ? Repo::find('sys_email_accounts', (int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$a) {
            return $this->notFound();
        }
        $a['password'] = Secret::decrypt($a['password_enc']);
        Logger::operation('update', 'sys_email_accounts#' . $a['id'] . ' test');
        [$ok, $msg] = Mail::testAccount($a, trim((string) $this->post('to')) ?: null);
        Repo::exec('UPDATE sys_email_accounts SET last_test_at = ?, last_test_ok = ?, last_test_message = ? WHERE id = ?', [Repo::now(), (int) $ok, mb_substr($msg, 0, 500), $a['id']]);
        $this->flash($ok ? 'success' : 'danger', ($ok ? t('ml.test_ok') : t('ml.test_fail')) . ': ' . $msg);
        return $this->redirect('sys_email/accounts');
    }
}
