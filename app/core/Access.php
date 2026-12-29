<?php
declare(strict_types=1);

namespace App\Core;

/** Ngu canh chia se (user/role/node) dung chung cho com_file (tap tin) va com_document (tai lieu). */
final class Access
{
    private static array $ctx = [];

    /** @return array{roles:int[],nodes:int[]} vai tro cua nguoi dung; don vi cua ho + moi don vi to tien (thanh vien don vi con thuoc don vi cha) */
    public static function context(int $uid): array
    {
        if (isset(self::$ctx[$uid])) {
            return self::$ctx[$uid];
        }
        $roles = array_map('intval', array_column(Repo::all('SELECT DISTINCT role_id FROM sys_acl_user_roles WHERE user_id = ? AND deleted_at IS NULL', [$uid]), 'role_id'));
        $nodes = [];
        foreach (Repo::all('SELECT n.path FROM sys_user_nodes un JOIN sys_org_nodes n ON n.id = un.node_id AND n.deleted_at IS NULL WHERE un.user_id = ?', [$uid]) as $r) {
            foreach (explode('/', trim($r['path'], '/')) as $p) {
                if ($p !== '') {
                    $nodes[(int) $p] = (int) $p;
                }
            }
        }
        return self::$ctx[$uid] = ['roles' => $roles, 'nodes' => array_values($nodes)];
    }

    /** Dieu kien SQL: ban ghi $alias co dong chia se trung nguoi dung $uid. @return array{0:string,1:array} */
    public static function aclExists(string $aclTable, string $fk, string $alias, int $uid, string $extra = ''): array
    {
        $c = self::context($uid);
        $or = ["(a.subject_type = 'user' AND a.subject_id = ?)"];
        $bind = [$uid];
        foreach (['role' => 'roles', 'node' => 'nodes'] as $type => $k) {
            if ($c[$k]) {
                [$ph, $b] = Repo::in($c[$k]);
                $or[] = "(a.subject_type = '$type' AND a.subject_id IN ($ph))";
                $bind = array_merge($bind, $b);
            }
        }
        return ["EXISTS (SELECT 1 FROM $aclTable a WHERE a.$fk = $alias.id AND (" . implode(' OR ', $or) . ")" . ($extra ? " AND $extra" : '') . ')', $bind];
    }

    /** Cac dong chia se (da doc tu CSDL) co ap dung cho nguoi dung khong. */
    public static function matches(array $row, int $uid): bool
    {
        $c = self::context($uid);
        return match ($row['subject_type']) {
            'user' => (int) $row['subject_id'] === $uid,
            'role' => in_array((int) $row['subject_id'], $c['roles'], true),
            'node' => in_array((int) $row['subject_id'], $c['nodes'], true),
            default => false,
        };
    }

    /** Don vi (id) cua nguoi dung nam trong cay con cua $nodeId (hoac chinh no)? */
    public static function inNodeTree(int $uid, ?int $nodeId): bool
    {
        return $nodeId !== null && in_array($nodeId, self::context($uid)['nodes'], true);
    }

    public static function validSubject(string $type, int $id): bool
    {
        return match ($type) {
            'user' => (bool) Repo::val("SELECT COUNT(*) FROM sys_user_users WHERE id = ? AND deleted_at IS NULL", [$id]),
            'role' => (bool) Repo::val("SELECT COUNT(*) FROM sys_acl_roles WHERE id = ? AND deleted_at IS NULL", [$id]),
            'node' => (bool) Repo::val("SELECT COUNT(*) FROM sys_org_nodes WHERE id = ? AND deleted_at IS NULL", [$id]),
            default => false,
        };
    }
}
