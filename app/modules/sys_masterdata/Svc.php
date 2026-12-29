<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata;

use App\Core\Report\Report;
use App\Core\Repo;

/** Nghiep vu ghi du lieu danh muc: kiem tra trung, nhat quan, quan he, gop. Loi nghiep vu = RuntimeException. */
final class Svc
{
    public const CARDS = ['n-1', '1-n', '1-1', 'n-n'];

    public static function norm(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    public static function catalog(string $code): ?array
    {
        return Repo::one('SELECT * FROM sys_masterdata_catalogs WHERE code = ? AND deleted_at IS NULL', [$code]);
    }

    public static function catalogById(int $id): ?array
    {
        return Repo::find('sys_masterdata_catalogs', $id);
    }

    /** @return array<int,array> */
    public static function catalogs(): array
    {
        return Repo::all('SELECT * FROM sys_masterdata_catalogs WHERE deleted_at IS NULL ORDER BY sort_order, code');
    }

    public static function attrs(int $catalogId): array
    {
        return Repo::all('SELECT * FROM sys_masterdata_attrs WHERE catalog_id = ? AND deleted_at IS NULL ORDER BY sort_order, id', [$catalogId]);
    }

    /** Loai co khai bao vai tro thi chi vai tro do (va super admin) duoc sua muc. */
    public static function canEdit(int $catalogId): bool
    {
        if (di('acl')->isSuper()) {
            return true;
        }
        $roles = array_map('intval', array_column(Repo::all('SELECT role_id FROM sys_masterdata_catalog_roles WHERE catalog_id = ? AND deleted_at IS NULL', [$catalogId]), 'role_id'));
        return !$roles || (bool) array_intersect($roles, Report::userRoleIds((int) di('auth')->id()));
    }

    private static function assertEditable(int $catalogId): void
    {
        if (!self::canEdit($catalogId)) {
            throw new \RuntimeException(t('mdm.err.catalog_role'));
        }
    }

    /** Khoa dong loai danh muc trong giao dich de hai nguoi khong cung tao muc trung. */
    private static function lock(int $catalogId): array
    {
        $c = Repo::one('SELECT * FROM sys_masterdata_catalogs WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$catalogId]);
        if (!$c) {
            throw new \RuntimeException(t('msg.not_found'));
        }
        return $c;
    }

    /** So ban ghi nghiep vu dang dung muc (khai bao o app/config/sys_masterdata_usage.php). */
    public static function usage(string $catalogCode, array $item): int
    {
        $n = 0;
        foreach (self::usageMap()[$catalogCode] ?? [] as [$table, $col, $match]) {
            $n += (int) ($match === 'name'
                ? Repo::val("SELECT COUNT(*) FROM `$table` WHERE deleted_at IS NULL AND LOWER(`$col`) COLLATE utf8mb4_bin = ?", [self::norm($item['name'])])
                : Repo::val("SELECT COUNT(*) FROM `$table` WHERE deleted_at IS NULL AND `$col` = ?", [$item['code']]));
        }
        return $n;
    }

    public static function usageMap(): array
    {
        return require APP_PATH . '/config/sys_masterdata_usage.php';
    }

    /**
     * Muc trung ten trong cung loai (danh muc cay: cung cap cha).
     * exact = giong sau khi chuan hoa hoa/thuong, khoang trang; loose = giong ca khi bo dau.
     */
    public static function duplicates(array $catalog, ?int $parentId, string $name, int $exceptId): array
    {
        $where = 'catalog_id = ? AND id <> ? AND deleted_at IS NULL' . ((int) $catalog['is_tree'] ? ' AND parent_id <=> ?' : '');
        $bind = array_merge([$catalog['id'], $exceptId], (int) $catalog['is_tree'] ? [$parentId] : []);
        return [
            'exact' => Repo::one("SELECT code, name FROM sys_masterdata_items WHERE $where AND name_norm = ? LIMIT 1", array_merge($bind, [self::norm($name)])),
            'loose' => Repo::one("SELECT code, name FROM sys_masterdata_items WHERE $where AND name = ? LIMIT 1", array_merge($bind, [trim($name)])),
        ];
    }

    private static function nextCode(array $catalog): string
    {
        $prefix = (string) $catalog['code_prefix'];
        $max = 0;
        foreach (Repo::all('SELECT code FROM sys_masterdata_items WHERE catalog_id = ? AND code LIKE ?', [$catalog['id'], Repo::likeEscape($prefix) . '%']) as $r) {
            $rest = substr($r['code'], strlen($prefix));
            if (ctype_digit($rest)) {
                $max = max($max, (int) $rest);
            }
        }
        return $prefix . str_pad((string) ($max + 1), (int) $catalog['code_digits'], '0', STR_PAD_LEFT);
    }

    public static function matchesPattern(array $catalog, string $code): bool
    {
        $p = (string) $catalog['code_pattern'];
        return $p === '' || @preg_match('~^(?:' . str_replace('~', '\~', $p) . ')$~u', $code) === 1;
    }

    /** Chuan hoa va kiem tra gia tri thuoc tinh. @return array<string,string> */
    private static function checkAttrs(array $catalog, array $input, int $id, array $old): array
    {
        $out = [];
        $others = null;
        foreach (self::attrs((int) $catalog['id']) as $a) {
            $v = array_key_exists($a['code'], $input) ? trim((string) (is_scalar($input[$a['code']]) ? $input[$a['code']] : '')) : (string) ($old[$a['code']] ?? '');
            if ($a['data_type'] === 'bool') {
                $v = $v === '' || $v === '0' ? '0' : '1';
            }
            if ($v === '') {
                if ((int) $a['is_required']) {
                    throw new \RuntimeException($a['label'] . ': ' . t('msg.required'));
                }
                continue;
            }
            if (mb_strlen($v) > 500 || ($a['data_type'] === 'number' && !is_numeric($v))
                || ($a['data_type'] === 'date' && !(preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])))) {
                throw new \RuntimeException($a['label'] . ': ' . t('msg.invalid_value'));
            }
            if ((int) $a['is_unique']) {
                $others ??= Repo::all('SELECT code, attributes FROM sys_masterdata_items WHERE catalog_id = ? AND id <> ? AND deleted_at IS NULL', [$catalog['id'], $id]);
                foreach ($others as $o) {
                    if (mb_strtolower((string) (json_decode((string) $o['attributes'], true)[$a['code']] ?? '')) === mb_strtolower($v)) {
                        throw new \RuntimeException($a['label'] . ': ' . t('msg.duplicate') . ' (' . $o['code'] . ')');
                    }
                }
            }
            $out[$a['code']] = $v;
        }
        return $out;
    }

    /**
     * Kiem tra mot muc truoc khi ghi. $in: code,name,parent_id,short_name,description,sort_order,status, attrs[].
     * @return array du lieu san sang ghi vao sys_masterdata_items
     */
    public static function prepare(array $catalog, array $in, ?array $old, bool $confirmed): array
    {
        $id = (int) ($old['id'] ?? 0);
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $in['name']));
        $code = strtoupper(trim((string) $in['code']));
        if ($code === '') {
            if ($old || !(int) $catalog['code_digits']) {
                throw new \RuntimeException(t('field.code') . ': ' . t('msg.required'));
            }
            $code = self::nextCode($catalog);
        }
        if ($name === '' || mb_strlen($name) > 200) {
            throw new \RuntimeException(t('field.name') . ': ' . t($name === '' ? 'msg.required' : 'msg.invalid_value'));
        }
        $codeChanged = !$old || $code !== $old['code'];
        if ($codeChanged) {
            if (!preg_match('/^[A-Z0-9_.\-]{1,50}$/', $code) || !self::matchesPattern($catalog, $code)) {
                throw new \RuntimeException(t('mdm.err.code_pattern', ['pattern' => (string) $catalog['code_pattern'] ?: 'A-Z 0-9 _ . -']));
            }
            if (Repo::val('SELECT id FROM sys_masterdata_items WHERE catalog_id = ? AND code = ? AND id <> ?', [$catalog['id'], $code, $id])) {
                throw new \RuntimeException(t('mdm.err.code_taken', ['code' => $code]));
            }
        }
        if ($old) {
            if ($codeChanged && ((int) $old['is_system'] || self::usage($catalog['code'], $old))) {
                throw new \RuntimeException(t('mdm.err.code_locked'));
            }
        }
        $parentId = (int) $catalog['is_tree'] ? ((int) ($in['parent_id'] ?? 0) ?: null) : null;
        $seen = [];
        for ($cur = $parentId; $cur; ) {
            $p = Repo::one('SELECT id, parent_id, catalog_id, deleted_at FROM sys_masterdata_items WHERE id = ?', [$cur]);
            if (!$p || (int) $p['catalog_id'] !== (int) $catalog['id'] || ($cur === $parentId && $p['deleted_at'] !== null)) {
                throw new \RuntimeException(t('mdm.err.parent'));
            }
            if ($cur === $id || isset($seen[$cur])) {
                throw new \RuntimeException(t('mdm.err.cycle'));
            }
            $seen[$cur] = true;
            $cur = (int) $p['parent_id'];
        }
        $renamed = !$old || self::norm($name) !== $old['name_norm'] || $parentId !== ($old['parent_id'] === null ? null : (int) $old['parent_id']);
        if ($renamed && $catalog['name_check'] !== 'off') {
            $dup = self::duplicates($catalog, $parentId, $name, $id);
            if ($dup['exact'] && $catalog['name_check'] === 'block') {
                throw new \RuntimeException(t('mdm.err.name_taken', ['code' => $dup['exact']['code'], 'name' => $dup['exact']['name']]));
            }
            $hit = $dup['exact'] ?: $dup['loose'];
            if ($hit && !$confirmed) {
                throw new DuplicateWarning(t('mdm.warn.name_similar', ['code' => $hit['code'], 'name' => $hit['name']]));
            }
        }
        $attrs = self::checkAttrs($catalog, (array) ($in['attrs'] ?? []), $id, (array) json_decode((string) ($old['attributes'] ?? ''), true));
        return [
            'parent_id' => $parentId, 'code' => $code, 'name' => $name, 'name_norm' => self::norm($name),
            'short_name' => mb_substr(trim((string) ($in['short_name'] ?? '')), 0, 50) ?: null,
            'description' => mb_substr(trim((string) ($in['description'] ?? '')), 0, 500) ?: null,
            'attributes' => $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null,
            'sort_order' => (int) ($in['sort_order'] ?? 0),
            'status' => ($in['status'] ?? '') === 'inactive' ? 'inactive' : 'active',
        ];
    }

    /** Them/sua mot muc kem ten theo ngon ngu ($names: language_id => ten, rong = bo ban dich). */
    public static function saveItem(int $catalogId, array $in, array $names, int $id, bool $confirmed): int
    {
        return Repo::tx(function () use ($catalogId, $in, $names, $id, $confirmed) {
            $catalog = self::lock($catalogId);
            self::assertEditable($catalogId);
            $old = $id ? Repo::find('sys_masterdata_items', $id) : null;
            if ($id && (!$old || (int) $old['catalog_id'] !== $catalogId)) {
                throw new \RuntimeException(t('msg.not_found'));
            }
            $data = self::prepare($catalog, $in, $old, $confirmed);
            if ($id) {
                Repo::update('sys_masterdata_items', $id, $data);
            } else {
                $id = Repo::insert('sys_masterdata_items', ['catalog_id' => $catalogId] + $data);
            }
            $langs = di('lang')->languages();
            foreach ($names as $langId => $n) {
                if (!isset($langs[(int) $langId])) {
                    continue;
                }
                $n = mb_substr(trim((string) $n), 0, 200);
                $row = Repo::one('SELECT * FROM sys_masterdata_item_names WHERE item_id = ? AND language_id = ?', [$id, (int) $langId]);
                if ($n === '') {
                    if ($row && $row['deleted_at'] === null) {
                        Repo::softDelete('sys_masterdata_item_names', (int) $row['id']);
                    }
                } elseif (!$row) {
                    Repo::insert('sys_masterdata_item_names', ['item_id' => $id, 'language_id' => (int) $langId, 'name' => $n]);
                } else {
                    if ($row['deleted_at'] !== null) {
                        Repo::restore('sys_masterdata_item_names', (int) $row['id']);
                    }
                    if ($row['name'] !== $n) {
                        Repo::update('sys_masterdata_item_names', (int) $row['id'], ['name' => $n]);
                    }
                }
            }
            return $id;
        });
    }

    public static function deleteItem(int $id): void
    {
        Repo::tx(function () use ($id) {
            $item = Repo::find('sys_masterdata_items', $id) ?? throw new \RuntimeException(t('msg.not_found'));
            $catalog = self::lock((int) $item['catalog_id']);
            self::assertEditable((int) $catalog['id']);
            if ((int) $item['is_system']) {
                throw new \RuntimeException(t('mdm.err.system'));
            }
            if (Repo::val('SELECT COUNT(*) FROM sys_masterdata_items WHERE parent_id = ? AND deleted_at IS NULL', [$id])) {
                throw new \RuntimeException(t('mdm.err.has_children'));
            }
            if (Repo::val('SELECT COUNT(*) FROM sys_masterdata_relations WHERE (from_item_id = ? OR to_item_id = ?) AND deleted_at IS NULL', [$id, $id])) {
                throw new \RuntimeException(t('mdm.err.has_relations'));
            }
            if ($n = self::usage($catalog['code'], $item)) {
                throw new \RuntimeException(t('mdm.err.in_use', ['n' => (string) $n]));
            }
            Repo::softDelete('sys_masterdata_items', $id);
        });
    }

    public static function restoreItem(int $id): void
    {
        Repo::tx(function () use ($id) {
            $item = Repo::find('sys_masterdata_items', $id, true);
            if (!$item || $item['deleted_at'] === null) {
                throw new \RuntimeException(t('msg.not_found'));
            }
            $catalog = self::lock((int) $item['catalog_id']);
            self::assertEditable((int) $catalog['id']);
            if ($item['merged_into_id']) {
                throw new \RuntimeException(t('mdm.err.merged'));
            }
            if ($item['parent_id'] && !Repo::find('sys_masterdata_items', (int) $item['parent_id'])) {
                throw new \RuntimeException(t('mdm.err.parent'));
            }
            if ($catalog['name_check'] === 'block') {
                $dup = self::duplicates($catalog, $item['parent_id'] === null ? null : (int) $item['parent_id'], $item['name'], $id)['exact'];
                if ($dup) {
                    throw new \RuntimeException(t('mdm.err.name_taken', ['code' => $dup['code'], 'name' => $dup['name']]));
                }
            }
            Repo::restore('sys_masterdata_items', $id);
        });
    }

    /** Vi pham so luong cua quan he (bo qua cap $exceptId). */
    private static function cardinalityBlocked(array $type, int $from, int $to, int $exceptId = 0): bool
    {
        $has = fn(string $col, int $v) => (bool) Repo::val("SELECT COUNT(*) FROM sys_masterdata_relations WHERE reltype_id = ? AND $col = ? AND id <> ? AND deleted_at IS NULL", [$type['id'], $v, $exceptId]);
        return (in_array($type['cardinality'], ['n-1', '1-1'], true) && $has('from_item_id', $from))
            || (in_array($type['cardinality'], ['1-n', '1-1'], true) && $has('to_item_id', $to));
    }

    public static function addRelation(int $typeId, int $from, int $to): void
    {
        Repo::tx(function () use ($typeId, $from, $to) {
            $type = Repo::find('sys_masterdata_reltypes', $typeId) ?? throw new \RuntimeException(t('msg.not_found'));
            self::lock((int) $type['from_catalog_id']);
            self::assertEditable((int) $type['from_catalog_id']);
            $a = Repo::find('sys_masterdata_items', $from);
            $b = Repo::find('sys_masterdata_items', $to);
            if (!$a || !$b || $from === $to || (int) $a['catalog_id'] !== (int) $type['from_catalog_id'] || (int) $b['catalog_id'] !== (int) $type['to_catalog_id']) {
                throw new \RuntimeException(t('msg.invalid_value'));
            }
            $row = Repo::one('SELECT * FROM sys_masterdata_relations WHERE reltype_id = ? AND from_item_id = ? AND to_item_id = ?', [$typeId, $from, $to]);
            if ($row && $row['deleted_at'] === null) {
                throw new \RuntimeException(t('msg.duplicate'));
            }
            if (self::cardinalityBlocked($type, $from, $to)) {
                throw new \RuntimeException(t('mdm.err.cardinality'));
            }
            if ($row) {
                Repo::restore('sys_masterdata_relations', (int) $row['id']);
            } else {
                Repo::insert('sys_masterdata_relations', ['reltype_id' => $typeId, 'from_item_id' => $from, 'to_item_id' => $to]);
            }
        });
    }

    public static function removeRelation(int $id): void
    {
        $r = Repo::find('sys_masterdata_relations', $id) ?? throw new \RuntimeException(t('msg.not_found'));
        self::assertEditable((int) Repo::val('SELECT from_catalog_id FROM sys_masterdata_reltypes WHERE id = ?', [$r['reltype_id']]));
        Repo::softDelete('sys_masterdata_relations', $id);
    }

    /** Gop $srcId vao $dstId: chuyen muc con, quan he, ban dich, thuoc tinh con thieu; xoa mem muc nguon. */
    public static function merge(int $srcId, int $dstId): void
    {
        Repo::tx(function () use ($srcId, $dstId) {
            $src = Repo::find('sys_masterdata_items', $srcId);
            $dst = Repo::find('sys_masterdata_items', $dstId);
            if (!$src || !$dst || $srcId === $dstId || $src['catalog_id'] !== $dst['catalog_id']) {
                throw new \RuntimeException(t('msg.invalid_value'));
            }
            $catalog = self::lock((int) $src['catalog_id']);
            self::assertEditable((int) $catalog['id']);
            if ((int) $src['is_system']) {
                throw new \RuntimeException(t('mdm.err.system'));
            }
            if ($n = self::usage($catalog['code'], $src)) {
                // ten trung nhau (chi khac hoa/thuong) thi du lieu nghiep vu van khop voi muc giu lai
                $byName = array_filter(self::usageMap()[$catalog['code']] ?? [], fn($u) => $u[2] !== 'name');
                if ($byName || self::norm($src['name']) !== self::norm($dst['name'])) {
                    throw new \RuntimeException(t('mdm.err.in_use', ['n' => (string) $n]));
                }
            }
            // muc giu lai dang nam duoi muc bi gop: dua len cap cua muc bi gop de khong tao vong lap
            $seen = [];
            for ($cur = (int) $dst['parent_id']; $cur && !isset($seen[$cur]); $cur = (int) Repo::val('SELECT parent_id FROM sys_masterdata_items WHERE id = ?', [$cur])) {
                if ($cur === $srcId) {
                    Repo::update('sys_masterdata_items', $dstId, ['parent_id' => $src['parent_id']]);
                    break;
                }
                $seen[$cur] = true;
            }
            foreach (Repo::all('SELECT id FROM sys_masterdata_items WHERE parent_id = ? AND id <> ?', [$srcId, $dstId]) as $c) {
                Repo::update('sys_masterdata_items', (int) $c['id'], ['parent_id' => $dstId]);
            }
            foreach (Repo::all('SELECT * FROM sys_masterdata_relations WHERE (from_item_id = ? OR to_item_id = ?) AND deleted_at IS NULL', [$srcId, $srcId]) as $r) {
                $type = Repo::find('sys_masterdata_reltypes', (int) $r['reltype_id'], true);
                $from = (int) $r['from_item_id'] === $srcId ? $dstId : (int) $r['from_item_id'];
                $to = (int) $r['to_item_id'] === $srcId ? $dstId : (int) $r['to_item_id'];
                Repo::softDelete('sys_masterdata_relations', (int) $r['id']);
                $row = Repo::one('SELECT * FROM sys_masterdata_relations WHERE reltype_id = ? AND from_item_id = ? AND to_item_id = ?', [$r['reltype_id'], $from, $to]);
                if ($from === $to || ($row && $row['deleted_at'] === null) || self::cardinalityBlocked($type, $from, $to)) {
                    continue;   // muc giu lai da co quan he tuong ung: bo cap cua muc bi gop
                }
                $row ? Repo::restore('sys_masterdata_relations', (int) $row['id']) : Repo::insert('sys_masterdata_relations', ['reltype_id' => $r['reltype_id'], 'from_item_id' => $from, 'to_item_id' => $to]);
            }
            foreach (Repo::all('SELECT * FROM sys_masterdata_item_names WHERE item_id = ? AND deleted_at IS NULL', [$srcId]) as $n) {
                $row = Repo::one('SELECT * FROM sys_masterdata_item_names WHERE item_id = ? AND language_id = ?', [$dstId, $n['language_id']]);
                if (!$row) {
                    Repo::insert('sys_masterdata_item_names', ['item_id' => $dstId, 'language_id' => $n['language_id'], 'name' => $n['name']]);
                } elseif ($row['deleted_at'] !== null) {
                    Repo::restore('sys_masterdata_item_names', (int) $row['id']);
                    Repo::update('sys_masterdata_item_names', (int) $row['id'], ['name' => $n['name']]);
                }
            }
            $attrs = (array) json_decode((string) $dst['attributes'], true) + (array) json_decode((string) $src['attributes'], true);
            if ($attrs) {
                Repo::update('sys_masterdata_items', $dstId, ['attributes' => json_encode($attrs, JSON_UNESCAPED_UNICODE)]);
            }
            Repo::update('sys_masterdata_items', $srcId, ['merged_into_id' => $dstId]);
            Repo::softDelete('sys_masterdata_items', $srcId);
        });
    }

    /** Xep muc theo cay (them 'depth'); muc mat cha duoc xem nhu goc. */
    public static function tree(array $rows): array
    {
        $ids = array_column($rows, 'id', 'id');
        $kids = [];
        foreach ($rows as $r) {
            $kids[isset($ids[$r['parent_id'] ?? 0]) ? $r['parent_id'] : 0][] = $r;
        }
        $out = [];
        $walk = function ($pid, int $depth) use (&$walk, &$out, $kids) {
            foreach ($kids[$pid] ?? [] as $r) {
                $out[] = $r + ['depth' => $depth];
                $walk($r['id'], $depth + 1);
            }
        };
        $walk(0, 0);
        return $out;
    }

    /** [id => "MA · Ten"] cac muc chua xoa cua mot loai (cho the select). */
    public static function itemOptions(int $catalogId, int $exceptId = 0): array
    {
        $out = [];
        foreach (self::tree(Repo::all('SELECT id, parent_id, code, name FROM sys_masterdata_items WHERE catalog_id = ? AND deleted_at IS NULL ORDER BY sort_order, code', [$catalogId])) as $r) {
            if ((int) $r['id'] !== $exceptId) {
                $out[$r['id']] = str_repeat('— ', $r['depth']) . $r['code'] . ' · ' . $r['name'];
            }
        }
        return $out;
    }
}
