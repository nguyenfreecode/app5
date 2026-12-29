<?php
declare(strict_types=1);

namespace App\Modules\Sys_user\Controllers;

use App\Core\Auth;
use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Repo;

/** Quan ly tai khoan: tao/sua/khoa/mo khoa, gan node (1 user thuoc 1 hoac nhieu node), dat lai mat khau, phien, lich su dang nhap. */
class UsersController extends CrudController
{
    protected string $cfEntity = 'users';
    protected string $table = 'sys_user_users';
    protected string $permFunc = 'users';
    protected string $titleKey = 'menu.users';
    protected array $searchCols = ['t.username', 't.full_name', 't.email', 't.employee_code'];
    protected array $actionPerm = ['lock' => 'edit', 'unlock' => 'edit', 'reset-password' => 'edit', 'totp-reset' => 'edit', 'history' => 'view'];
    private array $newNodes = [];
    private ?int $primaryNode = null;

    protected function scopeWhere(): array
    {
        $s = di('acl')->scope($this->permCode($this->dispatcher->getActionName()));
        if ($s === null) {
            return ['1=1', []];
        }
        [$ph, $b] = Repo::in($s);
        return ["EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = t.id AND un.node_id IN ($ph))", $b];
    }

    protected function fields(): array
    {
        $langs = [];
        foreach (di('lang')->languages() as $l) {
            $langs[$l['id']] = $l['native_name'];
        }
        return [
            ['name' => 'username', 'label' => 'field.username', 'required' => true, 'unique' => true],
            ['name' => 'employee_code', 'label' => 'field.employee_code', 'unique' => true, 'nullable' => true],
            ['name' => 'full_name', 'label' => 'field.full_name', 'required' => true],
            ['name' => 'email', 'label' => 'field.email', 'type' => 'email', 'unique' => true, 'nullable' => true],
            ['name' => 'phone', 'label' => 'field.phone', 'nullable' => true],
            ['name' => 'password', 'label' => 'field.password', 'type' => 'password', 'help' => 'help.password_edit'],
            ['name' => 'language_id', 'label' => 'field.language', 'type' => 'select', 'options' => $langs],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true,
                'options' => ['active' => t('status.active'), 'locked' => t('status.locked')], 'default' => 'active'],
            ['name' => 'allow_internet', 'label' => 'field.allow_internet', 'type' => 'checkbox', 'help' => 'help.allow_internet'],
            ['name' => 'must_change_password', 'label' => 'field.must_change_password', 'type' => 'checkbox', 'default' => 1],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'username', 'label' => 'field.username'],
            ['name' => 'employee_code', 'label' => 'field.employee_code'],
            ['name' => 'full_name', 'label' => 'field.full_name'],
            ['name' => 'email', 'label' => 'field.email'],
            ['type' => 'html', 'label' => 'field.nodes', 'fn' => fn(array $r) => e((string) $r['node_names'])],
            ['name' => 'allow_internet', 'label' => 'field.allow_internet', 'type' => 'bool'],
            ['name' => 'last_login_at', 'label' => 'field.last_login', 'type' => 'datetime'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function selectSql(): string
    {
        return "t.*, (SELECT GROUP_CONCAT(n.code ORDER BY n.path SEPARATOR ', ') FROM sys_user_nodes un JOIN sys_org_nodes n ON n.id = un.node_id WHERE un.user_id = t.id) AS node_names";
    }

    protected function rowActions(array $r): string
    {
        $h = '';
        $self = (int) $r['id'] === di('auth')->id();
        if (can('sys_user.sessions.view')) {
            $h .= '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_user/sessions?user=' . $r['id'])) . '" title="' . e(t('menu.sessions')) . '"><i class="bi bi-hdd-network"></i></a> ';
        }
        $h .= '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_user/users/history/' . $r['id'])) . '" title="' . e(t('menu.login_history')) . '"><i class="bi bi-clock-history"></i></a> ';
        if (can('sys_user.users.edit') && !$self) {
            $act = $r['status'] === 'active' ? 'lock' : 'unlock';
            $h .= '<form method="post" action="' . e(url('sys_user/users/' . $act)) . '" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $r['id'] . '">'
                . '<button class="btn btn-sm btn-outline-' . ($act === 'lock' ? 'warning' : 'success') . '" title="' . e(t('common.' . $act)) . '"><i class="bi bi-' . ($act === 'lock' ? 'lock' : 'unlock') . '"></i></button></form> ';
            $h .= '<form method="post" action="' . e(url('sys_user/users/reset-password')) . '" class="d-inline" data-confirm="' . e(t('msg.confirm_reset_password')) . '">' . csrf_field()
                . '<input type="hidden" name="id" value="' . (int) $r['id'] . '"><button class="btn btn-sm btn-outline-secondary" title="' . e(t('common.reset_password')) . '"><i class="bi bi-key"></i></button></form> ';
            if (!empty($r['totp_enabled_at'])) {
                $h .= '<form method="post" action="' . e(url('sys_user/users/totp-reset')) . '" class="d-inline" data-confirm="' . e(t('totp.confirm_reset')) . '">' . csrf_field()
                    . '<input type="hidden" name="id" value="' . (int) $r['id'] . '"><button class="btn btn-sm btn-outline-danger" title="' . e(t('totp.reset')) . '"><i class="bi bi-shield-x"></i></button></form> ';
            }
        }
        return $h;
    }

    /** Danh sach node co the gan (trong pham vi quyen cua nguoi thao tac). */
    private function manageableNodes(): array
    {
        $perm = 'sys_user.users.' . ($this->request->getPost('id') || ($this->dispatcher->getParams()[0] ?? null) ? 'edit' : 'add');
        [$sw, $sb] = di('acl')->scopeSql($perm, 't.id');
        return Repo::all("SELECT t.id, t.code, t.name, t.node_type, t.level FROM sys_org_nodes t WHERE t.deleted_at IS NULL AND t.status = 'active' AND $sw ORDER BY t.path", $sb);
    }

    protected function formVars(?array $row): array
    {
        if ($this->request->isPost()) {
            $sel = array_map('intval', (array) ($_POST['nodes'] ?? []));
            $primary = (int) ($_POST['primary_node'] ?? 0);
        } elseif ($row) {
            $cur = Repo::all('SELECT node_id, is_primary FROM sys_user_nodes WHERE user_id = ?', [$row['id']]);
            $sel = array_map(fn($r) => (int) $r['node_id'], $cur);
            $primary = 0;
            foreach ($cur as $c) {
                if ($c['is_primary']) {
                    $primary = (int) $c['node_id'];
                }
            }
        } else {
            $sel = [];
            $primary = 0;
        }
        $h = '<hr><h6>' . e(t('field.nodes')) . ' <small class="text-muted">' . e(t('help.user_nodes')) . '</small></h6>'
            . '<table class="table table-sm w-auto"><thead><tr><th></th><th>' . e(t('field.name')) . '</th><th>' . e(t('field.primary')) . '</th></tr></thead><tbody>';
        foreach ($this->manageableNodes() as $n) {
            $id = (int) $n['id'];
            $h .= '<tr><td><input class="form-check-input" type="checkbox" name="nodes[]" value="' . $id . '"' . (in_array($id, $sel, true) ? ' checked' : '') . '></td>'
                . '<td>' . str_repeat('— ', max(0, (int) $n['level'] - 1)) . e($n['code'] . ' · ' . $n['name']) . ' <span class="badge text-bg-light">' . e(t('node.' . $n['node_type'])) . '</span></td>'
                . '<td><input class="form-check-input" type="radio" name="primary_node" value="' . $id . '"' . ($primary === $id ? ' checked' : '') . '></td></tr>';
        }
        return ['extraFormHtml' => $h . '</tbody></table>'];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_.@\-]{3,60}$/', (string) ($data['username'] ?? ''))) {
            return t('msg.invalid_value') . ' (username)';
        }
        if ($old && !di('acl')->canManageUser((int) $old['id'])) {
            return t('msg.forbidden');
        }
        if (!$old) {
            $data['must_change_password'] = 1; // cap tai khoan lan dau: nguoi dung phai tu dat mat khau
        }
        $pw = (string) ($data['password'] ?? '');
        unset($data['password']);
        if ($pw === '' && !$old) {
            return t('msg.password_required');
        }
        if ($pw !== '') {
            if ($err = Auth::passwordError($pw, $old ? (int) $old['id'] : null, !empty($data['allow_internet']))) {
                return $err;
            }
            if ($old) {
                \App\Core\Security\Sec::rememberPassword((int) $old['id']);
            }
            $data['password_hash'] = Auth::hashPassword($pw);
            $data['password_changed_at'] = Repo::now();
        }
        if ($old && (int) $old['id'] === di('auth')->id() && ($data['status'] ?? 'active') !== 'active') {
            return t('msg.cannot_lock_self');
        }
        // gan node: chi duoc gan trong pham vi quyen; phai co it nhat 1 node
        $allowed = array_map(fn($n) => (int) $n['id'], $this->manageableNodes());
        $this->newNodes = array_values(array_intersect(array_map('intval', (array) ($_POST['nodes'] ?? [])), $allowed));
        $this->primaryNode = (int) ($_POST['primary_node'] ?? 0);
        if (!$this->newNodes) {
            return t('msg.user_need_node');
        }
        if (!in_array($this->primaryNode, $this->newNodes, true)) {
            $this->primaryNode = $this->newNodes[0];
        }
        if (($data['status'] ?? '') === 'active' && $old && $old['status'] === 'locked') {
            $data['failed_attempts'] = 0;
            $data['locked_until'] = null;
        }
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        if (!$isNew && isset($data['password_hash'])) { // doi mat khau -> thu hoi cac phien khac
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL AND session_token <> ?',
                [Repo::now(), di('auth')->id(), $id, (string) di('session')->get('auth_token')]);
        }
        $allowed = array_map(fn($n) => (int) $n['id'], $this->manageableNodes());
        $cur = Repo::all('SELECT node_id FROM sys_user_nodes WHERE user_id = ?', [$id]);
        $before = array_map(fn($r) => (int) $r['node_id'], $cur);
        // chi dong bo cac node nam trong pham vi quan ly, giu nguyen node ngoai pham vi
        $keep = array_diff($before, $allowed);
        $final = array_values(array_unique(array_merge($keep, $this->newNodes)));
        Repo::exec('DELETE FROM sys_user_nodes WHERE user_id = ?', [$id]);
        foreach ($final as $nid) {
            Repo::exec('INSERT INTO sys_user_nodes (user_id, node_id, is_primary) VALUES (?, ?, ?)', [$id, $nid, $nid === $this->primaryNode ? 1 : 0]);
        }
        sort($before);
        sort($final);
        if ($before !== $final) {
            Logger::data('sys_user_nodes', $id, 'update', ['node_ids' => $before], ['node_ids' => $final]);
        }
    }

    protected function canDelete(array $row): ?string
    {
        if ((int) $row['id'] === di('auth')->id()) {
            return t('msg.cannot_delete_self');
        }
        return di('acl')->canManageUser((int) $row['id']) ? null : t('msg.forbidden');
    }

    public function restoreAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        if ($id && !di('acl')->canManageUser($id)) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect($this->base());
        }
        return parent::restoreAction();
    }

    private function setStatus(string $status)
    {
        $row = $this->request->isPost() ? $this->findScoped($this->request->getPost('id', 'int')) : null;
        if (!$row || $row['deleted_at'] !== null) {
            return $this->notFound();
        }
        if ((int) $row['id'] === di('auth')->id()) {
            $this->flash('danger', t('msg.cannot_lock_self'));
            return $this->redirect('sys_user/users');
        }
        if (!di('acl')->canManageUser((int) $row['id'])) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('sys_user/users');
        }
        $data = ['status' => $status];
        if ($status === 'active') {
            $data += ['failed_attempts' => 0, 'locked_until' => null];
        } else {
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL', [Repo::now(), di('auth')->id(), $row['id']]);
        }
        Logger::operation($status === 'active' ? 'unlock' : 'lock', ($status === 'active' ? 'unlock' : 'lock') . ' user ' . $row['username']);
        Repo::update($this->table, $row['id'], $data);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_user/users');
    }

    public function lockAction()
    {
        return $this->setStatus('locked');
    }

    public function unlockAction()
    {
        return $this->setStatus('active');
    }

    /** Admin dat mat khau tam (cho user khong co email); user phai doi mat khau o lan dang nhap sau. */
    public function resetPasswordAction()
    {
        $row = $this->request->isPost() ? $this->findScoped($this->request->getPost('id', 'int')) : null;
        if (!$row || $row['deleted_at'] !== null) {
            return $this->notFound();
        }
        if (!di('acl')->canManageUser((int) $row['id'])) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('sys_user/users');
        }
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $tmp = '';
        for ($i = 0; $i < 10; $i++) {
            $tmp .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $tmp .= random_int(2, 9) . 'a';
        Logger::operation('reset_password', 'admin reset password of ' . $row['username']);
        Repo::update($this->table, $row['id'], ['password_hash' => Auth::hashPassword($tmp), 'password_changed_at' => Repo::now(), 'must_change_password' => 1, 'failed_attempts' => 0, 'locked_until' => null]);
        Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL', [Repo::now(), di('auth')->id(), $row['id']]);
        $this->flash('warning', t('msg.temp_password', ['user' => $row['username'], 'password' => $tmp]));
        return $this->redirect('sys_user/users');
    }

    /** Nguoi dung mat dien thoai va ma du phong: quan tri tat xac thuc hai lop, thu hoi moi phien. */
    public function totpResetAction()
    {
        $row = $this->request->isPost() ? $this->findScoped($this->request->getPost('id', 'int')) : null;
        if (!$row || $row['deleted_at'] !== null) {
            return $this->notFound();
        }
        if ((int) $row['id'] === di('auth')->id() || !di('acl')->canManageUser((int) $row['id'])) { // cua chinh minh: tat o ho so (can ma)
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect('sys_user/users');
        }
        Logger::operation('update', 'disable two-factor authentication of ' . $row['username']);
        \App\Core\Security\Totp::disable((int) $row['id']);
        Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL', [Repo::now(), di('auth')->id(), $row['id']]);
        $this->flash('success', t('totp.disabled_ok'));
        return $this->redirect('sys_user/users');
    }

    public function historyAction($id = null)
    {
        $row = $this->findScoped($id);
        if (!$row) {
            return $this->notFound();
        }
        $pg = Repo::page('*', 'sys_user_login_history', ['user_id = ?'], [$row['id']], 'id DESC', $this->page());
        $this->render('sys_user/users/history', ['title' => t('menu.login_history') . ': ' . $row['username'], 'pg' => $pg, 'back' => 'sys_user/users']);
    }
}
