<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\Cache;

/**
 * Doc danh muc dung chung (sys_masterdata) cho moi module. Khong kiem tra quyen: du lieu dung chung toan he thong.
 * Bang nghiep vu luu CODE cua muc (khong luu id).
 *   MasterData::options('UNIT')                              [ma => ten theo ngon ngu hien tai], chi muc dang hoat dong
 *   MasterData::exists('UNIT', $code)                        kiem tra trong saveAction
 *   MasterData::get('CURRENCY', 'VND')['attrs']['decimals']
 *   MasterData::related('PROVINCE_COUNTRY', 'VN-HN')         [ma => ten] cua muc duoc lien ket
 *   MasterData::related('PROVINCE_COUNTRY', 'VN', true)      chieu nguoc: cac tinh cua VN
 */
final class MasterData
{
    /** Tat ca muc chua xoa cua mot danh muc dang hoat dong. @return array<string,array> ma => muc */
    public static function items(string $catalog, bool $activeOnly = true): array
    {
        $lang = di('lang')->code();
        $all = (array) Cache::remember('sys_masterdata', 'c|' . $catalog . '|' . $lang, function () use ($catalog, $lang) {
            $rows = Repo::all(
                "SELECT i.id, i.code, i.name, i.short_name, i.status, i.attributes, p.code AS parent_code, n.name AS local_name
                   FROM sys_masterdata_items i
                   JOIN sys_masterdata_catalogs c ON c.id = i.catalog_id AND c.code = ? AND c.status = 'active' AND c.deleted_at IS NULL
              LEFT JOIN sys_masterdata_items p ON p.id = i.parent_id AND p.deleted_at IS NULL
              LEFT JOIN sys_lang_languages l ON l.code = ?
              LEFT JOIN sys_masterdata_item_names n ON n.item_id = i.id AND n.language_id = l.id AND n.deleted_at IS NULL
                  WHERE i.deleted_at IS NULL
               ORDER BY i.sort_order, i.code", [$catalog, $lang]);
            $out = [];
            foreach ($rows as $r) {
                $out[$r['code']] = ['id' => (int) $r['id'], 'code' => $r['code'], 'name' => $r['local_name'] ?: $r['name'], 'base_name' => $r['name'],
                    'short_name' => $r['short_name'], 'parent_code' => $r['parent_code'], 'status' => $r['status'],
                    'attrs' => (array) json_decode((string) $r['attributes'], true)];
            }
            return $out;
        });
        return $activeOnly ? array_filter($all, fn($i) => $i['status'] === 'active') : $all;
    }

    private static function names(array $items): array
    {
        $out = [];
        foreach ($items as $code => $i) {
            $out[$code] = $i['name'];
        }
        return $out;
    }

    public static function options(string $catalog): array
    {
        return self::names(self::items($catalog));
    }

    /** Muc theo ma, ke ca da ngung dung (de hien thi du lieu cu). */
    public static function get(string $catalog, string $code): ?array
    {
        return self::items($catalog, false)[$code] ?? null;
    }

    public static function name(string $catalog, ?string $code): string
    {
        return $code === null || $code === '' ? '' : (self::get($catalog, $code)['name'] ?? $code);
    }

    public static function exists(string $catalog, string $code): bool
    {
        return isset(self::items($catalog)[$code]);
    }

    public static function children(string $catalog, string $code): array
    {
        return self::names(array_filter(self::items($catalog), fn($i) => $i['parent_code'] === $code));
    }

    public static function related(string $relation, string $code, bool $reverse = false): array
    {
        $def = (array) Cache::remember('sys_masterdata', 'r|' . $relation, function () use ($relation) {
            $t = Repo::one('SELECT r.id, f.code AS from_code, t.code AS to_code FROM sys_masterdata_reltypes r JOIN sys_masterdata_catalogs f ON f.id = r.from_catalog_id
                              JOIN sys_masterdata_catalogs t ON t.id = r.to_catalog_id WHERE r.code = ? AND r.deleted_at IS NULL', [$relation]);
            if (!$t) {
                return [];
            }
            return ['from' => $t['from_code'], 'to' => $t['to_code'], 'pairs' => Repo::all(
                'SELECT f.code AS f, t.code AS t FROM sys_masterdata_relations x JOIN sys_masterdata_items f ON f.id = x.from_item_id AND f.deleted_at IS NULL
                   JOIN sys_masterdata_items t ON t.id = x.to_item_id AND t.deleted_at IS NULL WHERE x.reltype_id = ? AND x.deleted_at IS NULL', [$t['id']])];
        });
        if (!$def) {
            return [];
        }
        $codes = [];
        foreach ($def['pairs'] as $p) {
            if ($p[$reverse ? 't' : 'f'] === $code) {
                $codes[$p[$reverse ? 'f' : 't']] = true;
            }
        }
        return self::names(array_intersect_key(self::items($reverse ? $def['from'] : $def['to']), $codes));
    }
}
