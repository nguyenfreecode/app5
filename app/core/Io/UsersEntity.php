<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Auth;
use App\Core\Repo;

/** sys_user - Tai khoan. Nhap: gan vao 1 node theo ma (trong pham vi quyen), khong gan vai tro, khong xuat mat khau. */
final class UsersEntity extends IoEntity
{
    public function key(): string { return 'sys_user.users'; }
    public function labelKey(): string { return 'menu.users'; }
    public function permBase(): string { return 'sys_user.users'; }
    public function naturalKey(): string { return 'username'; }

    public function columns(): array
    {
        return [
            'username' => ['label' => 'field.username', 'type' => 'text', 'required' => true, 'max' => 60, 'sample' => 'nguyen.van.a'],
            'full_name' => ['label' => 'field.full_name', 'type' => 'text', 'required' => true, 'max' => 150, 'sample' => 'Nguyễn Văn A'],
            'employee_code' => ['label' => 'field.employee_code', 'type' => 'text', 'max' => 50, 'sample' => 'NV001'],
            'email' => ['label' => 'field.email', 'type' => 'text', 'max' => 190, 'sample' => 'a@example.com'],
            'phone' => ['label' => 'field.phone', 'type' => 'text', 'max' => 30, 'sample' => '0900000000'],
            'node_code' => ['label' => 'io.col.node_code', 'type' => 'text', 'required' => true, 'max' => 50, 'sample' => 'ABC-HCM-IT'],
            'language' => ['label' => 'field.language', 'type' => 'text', 'max' => 10, 'sample' => 'vi'],
            'status' => ['label' => 'field.status', 'type' => 'enum', 'enum' => ['active' => 'status.active', 'locked' => 'status.locked'], 'sample' => 'active'],
            'password' => ['label' => 'field.password', 'type' => 'text', 'max' => 100, 'export' => false, 'sample' => 'Welcome@123'],
        ];
    }

    public function filters(): array
    {
        return ['status' => 'field.status'];
    }

    public function load(array $filters, int $limit): array
    {
        $s = di('acl')->scope('sys_user.users.view');
        $where = ['u.deleted_at IS NULL'];
        $bind = [];
        if ($s !== null) {
            [$ph, $b] = Repo::in($s ?: [0]);
            $where[] = "EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = u.id AND un.node_id IN ($ph))";
            $bind = $b;
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $bind[] = $filters['status'];
        }
        return Repo::all('SELECT u.username, u.full_name, u.employee_code, u.email, u.phone, l.code AS language, u.status,
                                 (SELECT n.code FROM sys_user_nodes un JOIN sys_org_nodes n ON n.id = un.node_id WHERE un.user_id = u.id ORDER BY un.is_primary DESC, n.id LIMIT 1) AS node_code
                            FROM sys_user_users u LEFT JOIN sys_lang_languages l ON l.id = u.language_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.username LIMIT ' . (int) $limit, $bind);
    }

    public function find(string $key): ?array
    {
        $r = Repo::one('SELECT * FROM sys_user_users WHERE username = ?', [$key]);
        if ($r) {
            $r['_deleted'] = $r['deleted_at'] !== null;
            // tai khoan ngoai pham vi quyen cua nguoi nhap -> coi nhu khong the sua
            $s = di('acl')->scope('sys_user.users.edit');
            $r['_in_scope'] = $s === null || (bool) Repo::val('SELECT COUNT(*) FROM sys_user_nodes WHERE user_id = ? AND node_id IN (' . Repo::in($s ?: [0])[0] . ')', array_merge([$r['id']], Repo::in($s ?: [0])[1]));
        }
        return $r;
    }

    public function check(array $row, ?array $existing, string $action, array &$ctx): ?string
    {
        if (isset($row['username']) && !preg_match('/^[A-Za-z0-9_.@\-]{3,60}$/', (string) $row['username'])) {
            return t('msg.invalid_value') . ' (username)';
        }
        if ($action === 'update' && (!$existing['_in_scope'] || !di('acl')->canManageUser((int) $existing['id']))) {
            return t('msg.forbidden');
        }
        $email = (string) ($row['email'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return t('msg.invalid_value') . ' (email)';
        }
        // email / ma nhan vien duy nhat (ke ca ban ghi da xoa mem vi rang buoc duy nhat o CSDL)
        foreach (['email', 'employee_code'] as $k) {
            $v = (string) ($row[$k] ?? '');
            if ($v === '') {
                continue;
            }
            $dup = Repo::val("SELECT username FROM sys_user_users WHERE $k = ? AND id <> ?", [$v, $existing['id'] ?? 0]);
            if ($dup || isset($ctx['uniq'][$k][strtolower($v)]) && $ctx['uniq'][$k][strtolower($v)] !== ($row['username'] ?? '')) {
                return t('msg.duplicate') . ' (' . $k . ')';
            }
            $ctx['uniq'][$k][strtolower($v)] = $row['username'] ?? '';
        }
        if (isset($row['node_code']) && $row['node_code'] !== '' || $action === 'insert') {
            $node = Repo::one('SELECT id FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL AND status = \'active\'', [strtoupper((string) ($row['node_code'] ?? ''))]);
            if (!$node) {
                return t('io.err.node_not_found', ['code' => (string) ($row['node_code'] ?? '')]);
            }
            if (!di('acl')->canNode($action === 'insert' ? 'sys_user.users.add' : 'sys_user.users.edit', (int) $node['id'])) {
                return t('io.err.node_forbidden', ['code' => (string) $row['node_code']]);
            }
        }
        if (!empty($row['language']) && !$this->languageId((string) $row['language'])) {
            return t('msg.invalid_value') . ' (language)';
        }
        $pw = (string) ($row['password'] ?? '');
        if ($action === 'insert' && $pw === '') {
            return t('msg.password_required');
        }
        if ($pw !== '' && ($err = Auth::passwordError($pw, $action === 'update' ? (int) $existing['id'] : null))) {
            return $err;
        }
        if ($action === 'update' && (int) $existing['id'] === (int) di('auth')->id() && ($row['status'] ?? 'active') !== 'active') {
            return t('msg.cannot_lock_self');
        }
        return null;
    }

    private function languageId(string $code): ?int
    {
        foreach (di('lang')->languages() as $l) {
            if (strcasecmp($l['code'], $code) === 0) {
                return (int) $l['id'];
            }
        }
        return null;
    }

    public function insert(array $row): int
    {
        $node = (int) Repo::val("SELECT id FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL", [strtoupper((string) $row['node_code'])]);
        $id = Repo::insert('sys_user_users', [
            'username' => $row['username'], 'full_name' => $row['full_name'], 'employee_code' => ($row['employee_code'] ?? '') !== '' ? $row['employee_code'] : null,
            'email' => ($row['email'] ?? '') !== '' ? $row['email'] : null, 'phone' => ($row['phone'] ?? '') !== '' ? $row['phone'] : null,
            'language_id' => !empty($row['language']) ? $this->languageId((string) $row['language']) : null,
            'status' => $row['status'] ?? 'active', 'password_hash' => Auth::hashPassword((string) $row['password']),
            'password_changed_at' => Repo::now(), 'must_change_password' => 1, 'allow_internet' => 0,
        ]);
        Repo::exec('INSERT INTO sys_user_nodes (user_id, node_id, is_primary) VALUES (?, ?, 1)', [$id, $node]);
        return $id;
    }

    public function update(array $existing, array $row): void
    {
        $upd = [];
        foreach (['full_name', 'status'] as $k) {
            if (isset($row[$k]) && $row[$k] !== '') {
                $upd[$k] = $row[$k];
            }
        }
        foreach (['employee_code', 'email', 'phone'] as $k) {
            if (array_key_exists($k, $row)) {
                $upd[$k] = $row[$k] !== '' ? $row[$k] : null;
            }
        }
        if (!empty($row['language'])) {
            $upd['language_id'] = $this->languageId((string) $row['language']);
        }
        if (($row['password'] ?? '') !== '') {
            $upd['password_hash'] = Auth::hashPassword((string) $row['password']);
            $upd['password_changed_at'] = Repo::now();
            $upd['must_change_password'] = 1;
        }
        if ($upd) {
            Repo::update('sys_user_users', (int) $existing['id'], $upd);
        }
        if (isset($upd['password_hash'])) { // doi mat khau -> thu hoi phien cu
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL AND session_token <> ?',
                [Repo::now(), di('auth')->id(), $existing['id'], (string) di('session')->get('auth_token')]);
        }
        if (!empty($row['node_code'])) { // them (khong go bo) node, dat lam node chinh neu chua co node nao trong pham vi
            $node = (int) Repo::val('SELECT id FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL', [strtoupper((string) $row['node_code'])]);
            if ($node && !Repo::val('SELECT COUNT(*) FROM sys_user_nodes WHERE user_id = ? AND node_id = ?', [$existing['id'], $node])) {
                Repo::exec('INSERT INTO sys_user_nodes (user_id, node_id, is_primary) VALUES (?, ?, 0)', [$existing['id'], $node]);
            }
        }
    }
}
