<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Xac dinh "nguoi chiu trach nhiem" dung chung cho Workflow (sys_workflow) va Approval (sys_approval).
 * Kieu: user (1 nguoi) | role (nguoi giu vai tro do, co pham vi node bao trum node cua chung tu) | node (thanh vien don vi va don vi con).
 */
final class Approvers
{
    /** @return int[] id nguoi dung dang hoat dong */
    public static function candidates(string $type, ?int $id, ?int $nodeId = null): array
    {
        if (!$id) {
            return [];
        }
        switch ($type) {
            case 'user':
                $rows = Repo::all("SELECT id AS user_id FROM sys_user_users WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$id]);
                break;
            case 'role':
                $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ? AND deleted_at IS NULL', [$nodeId]) : '';
                $rows = Repo::all(
                    "SELECT DISTINCT ur.user_id
                       FROM sys_acl_user_roles ur
                       JOIN sys_user_users u ON u.id = ur.user_id AND u.status = 'active' AND u.deleted_at IS NULL
                       JOIN sys_acl_roles r ON r.id = ur.role_id AND r.status = 'active' AND r.deleted_at IS NULL
                  LEFT JOIN sys_org_nodes n ON n.id = ur.node_id AND n.deleted_at IS NULL
                      WHERE ur.role_id = ? AND ur.deleted_at IS NULL
                        AND (ur.node_id IS NULL
                             OR (n.id IS NOT NULL AND ? <> '' AND (ur.node_id = ? OR (ur.include_children = 1 AND ? LIKE CONCAT(n.path, '%')))))",
                    [$id, $path, $nodeId ?? 0, $path]);
                break;
            case 'node':
                [$ph, $bind] = Repo::in(Repo::descendantIds($id));
                $rows = Repo::all(
                    "SELECT DISTINCT un.user_id FROM sys_user_nodes un
                       JOIN sys_user_users u ON u.id = un.user_id AND u.status = 'active' AND u.deleted_at IS NULL
                      WHERE un.node_id IN ($ph)", $bind);
                break;
            default:
                return [];
        }
        return array_map(fn($r) => (int) $r['user_id'], $rows);
    }

    public static function isCandidate(int $userId, string $type, ?int $id, ?int $nodeId = null): bool
    {
        return in_array($userId, self::candidates($type, $id, $nodeId), true);
    }

    /** Ten hien thi cua nguoi/vai tro/don vi chiu trach nhiem. */
    public static function label(string $type, ?int $id): string
    {
        if (!$id) {
            return $type === 'requester' ? t('wf.assignee.requester') : '—';
        }
        switch ($type) {
            case 'user':
                $r = Repo::one('SELECT username, full_name FROM sys_user_users WHERE id = ?', [$id]);
                return $r ? $r['full_name'] . ' (' . $r['username'] . ')' : '#' . $id;
            case 'role':
                $r = Repo::one('SELECT name FROM sys_acl_roles WHERE id = ?', [$id]);
                return $r ? $r['name'] : '#' . $id;
            case 'node':
                $r = Repo::one('SELECT code, name FROM sys_org_nodes WHERE id = ?', [$id]);
                return $r ? $r['code'] . ' · ' . $r['name'] : '#' . $id;
        }
        return '—';
    }

    /** Danh sach lua chon cho form: [type => [id => label]] */
    public static function options(): array
    {
        $o = ['user' => [], 'role' => [], 'node' => []];
        foreach (Repo::all("SELECT id, username, full_name FROM sys_user_users WHERE deleted_at IS NULL AND status = 'active' ORDER BY username") as $r) {
            $o['user'][$r['id']] = $r['username'] . ' — ' . $r['full_name'];
        }
        foreach (Repo::all("SELECT id, code, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name") as $r) {
            $o['role'][$r['id']] = $r['name'] . ' (' . $r['code'] . ')';
        }
        foreach (Repo::all("SELECT id, code, name, level FROM sys_org_nodes WHERE deleted_at IS NULL AND status = 'active' ORDER BY path") as $r) {
            $o['node'][$r['id']] = str_repeat('— ', max(0, (int) $r['level'] - 1)) . $r['code'] . ' · ' . $r['name'];
        }
        return $o;
    }
}
