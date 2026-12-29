<?php
declare(strict_types=1);

namespace App\Core;

/**
 * RBAC: vai tro (co ke thua vai tro cha) -> quyen (module.chuc_nang.thao_tac),
 * gan cho user theo pham vi node (cong ty/chi nhanh/bo phan/nhom) hoac toan he thong.
 */
final class Acl
{
    /** @var array<string,array{all:bool,nodes:int[]}>|null */
    private ?array $grants = null;
    private bool $super = false;

    public function reset(): void
    {
        $this->grants = null;
        $this->super = false;
    }

    private function load(): void
    {
        $this->grants = [];
        $uid = di('auth')->id();
        if (!$uid) {
            return;
        }
        $c = \App\Core\Cache\Cache::get('acl', 'u' . $uid, $hit);
        if ($hit && is_array($c)) {
            $this->grants = $c['g'];
            $this->super = (bool) $c['s'];
            return;
        }
        $t0 = microtime(true);
        $this->build($uid);
        \App\Core\Cache\Cache::set('acl', 'u' . $uid, ['g' => $this->grants, 's' => $this->super], null, (int) round((microtime(true) - $t0) * 1000));
    }

    private function build(int $uid): void
    {
        $assign = Repo::all(
            'SELECT ur.role_id, ur.node_id, ur.include_children, r.is_super, n.id AS nid
               FROM sys_acl_user_roles ur
               JOIN sys_acl_roles r ON r.id = ur.role_id AND r.status = \'active\' AND r.deleted_at IS NULL
          LEFT JOIN sys_org_nodes n ON n.id = ur.node_id AND n.deleted_at IS NULL
              WHERE ur.user_id = ? AND ur.deleted_at IS NULL', [$uid]);

        $roleCache = [];
        foreach ($assign as $a) {
            if ($a['node_id'] !== null && $a['nid'] === null) {
                continue; // node da bi xoa -> bo qua phan cong
            }
            $global = $a['node_id'] === null;
            $nodes = [];
            if (!$global) {
                $nodes = (int) $a['include_children'] ? Repo::descendantIds((int) $a['node_id']) : [(int) $a['node_id']];
            }
            [$codes, $isSuper] = $roleCache[$a['role_id']] ??= $this->roleChain((int) $a['role_id']);
            if ($isSuper) {
                if ($global) {
                    $this->super = true;
                }
                $codes = array_column(Repo::all('SELECT code FROM sys_acl_permissions WHERE deleted_at IS NULL'), 'code');
            }
            foreach ($codes as $code) {
                $g = &$this->grants[$code];
                $g ??= ['all' => false, 'nodes' => []];
                if ($global) {
                    $g['all'] = true;
                } else {
                    $g['nodes'] = array_values(array_unique(array_merge($g['nodes'], $nodes)));
                }
                unset($g);
            }
        }
    }

    /**
     * Nguoi hien tai co duoc thao tac len tai khoan $uid khong (dat lai mat khau, sua, khoa, cap API key...).
     * Chi khi moi quyen (kem pham vi) cua tai khoan do deu nam trong quyen cua minh; super admin chi super moi duoc.
     */
    public function canManageUser(int $uid): bool
    {
        if ($this->isSuper() || $uid === (int) di('auth')->id()) {
            return true;
        }
        $other = new self();
        $other->grants = [];
        $other->build($uid);
        if ($other->super) {
            return false;
        }
        foreach ($other->grants as $code => $g) {
            $mine = $this->grants()[$code] ?? null;
            if (!$mine || (!$mine['all'] && ($g['all'] || array_diff($g['nodes'], $mine['nodes'])))) {
                return false;
            }
        }
        return true;
    }

    /** Quyen cua vai tro + cac vai tro cha (ke thua). @return array{0:string[],1:bool} */
    private function roleChain(int $roleId): array
    {
        $ids = [];
        $super = false;
        $cur = $roleId;
        while ($cur && !in_array($cur, $ids, true)) {
            $r = Repo::one('SELECT id, parent_id, is_super, status FROM sys_acl_roles WHERE id = ? AND deleted_at IS NULL', [$cur]);
            if (!$r || $r['status'] !== 'active') {
                break;
            }
            $ids[] = (int) $r['id'];
            $super = $super || (bool) $r['is_super'];
            $cur = $r['parent_id'] ? (int) $r['parent_id'] : 0;
        }
        if (!$ids) {
            return [[], false];
        }
        [$ph, $bind] = Repo::in($ids);
        $rows = Repo::all("SELECT DISTINCT p.code FROM sys_acl_role_permissions rp JOIN sys_acl_permissions p ON p.id = rp.permission_id AND p.deleted_at IS NULL WHERE rp.role_id IN ($ph)", $bind);
        return [array_column($rows, 'code'), $super];
    }

    /** Quyen hieu luc cua mot vai tro (gom ke thua). @return array{0:string[],1:bool} [ma quyen, co phai super] */
    public function roleCodes(int $roleId): array
    {
        [$codes, $super] = $this->roleChain($roleId);
        if ($super) {
            $codes = array_column(Repo::all('SELECT code FROM sys_acl_permissions WHERE deleted_at IS NULL'), 'code');
        }
        return [$codes, $super];
    }

    private function grants(): array
    {
        if ($this->grants === null) {
            $this->load();
        }
        return $this->grants;
    }

    public function isSuper(): bool
    {
        $this->grants();
        return $this->super;
    }

    public function can(string $code): bool
    {
        return isset($this->grants()[$code]);
    }

    /** Co quyen tren mot node cu the khong (vd khi them user vao node X). */
    public function canNode(string $code, int $nodeId): bool
    {
        $s = $this->scope($code);
        return $s === null || in_array($nodeId, $s, true);
    }

    /**
     * Pham vi du lieu cua quyen: null = toan bo; mang id node = chi cac node do (da gom con chau); [] = khong co.
     * Dung cho nghiep vu:  $ids = di('acl')->scope('bsn001.products.view');  ... WHERE node_id IN (...)
     */
    public function scope(string $code): ?array
    {
        $g = $this->grants()[$code] ?? null;
        if (!$g) {
            return [];
        }
        return $g['all'] ? null : $g['nodes'];
    }

    /** Tra ve [dieu_kien_sql, bind] de loc bang theo cot node. */
    public function scopeSql(string $code, string $column): array
    {
        $s = $this->scope($code);
        if ($s === null) {
            return ['1=1', []];
        }
        if (!$s) {
            return ['1=0', []];
        }
        [$ph, $bind] = Repo::in($s);
        return ["$column IN ($ph)", $bind];
    }
}
