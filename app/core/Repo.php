<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Db\Enum;
use Phalcon\Di\Di;

/**
 * Lop truy cap du lieu dung chung: audit, xoa mem, ghi Data Change Log (sys_log) tu dong.
 * Moi bang nghiep vu nen co cot: created_at/by, updated_at/by, deleted_at/by.
 */
final class Repo
{
    public static function db()
    {
        return Di::getDefault()->getShared('db');
    }

    public static function all(string $sql, array $bind = []): array
    {
        return self::db()->fetchAll($sql, Enum::FETCH_ASSOC, $bind);
    }

    public static function one(string $sql, array $bind = []): ?array
    {
        $rows = self::all($sql, $bind);
        return $rows[0] ?? null;
    }

    /** Chay UPDATE/DELETE va tra so dong bi tac dong (dung de "giu cho" atomically). */
    public static function affected(string $sql, array $bind = []): int
    {
        self::exec($sql, $bind);
        return (int) self::db()->affectedRows();
    }

    public static function val(string $sql, array $bind = [])
    {
        $row = self::one($sql, $bind);
        return $row === null ? null : reset($row);
    }

    public static function exec(string $sql, array $bind = []): bool
    {
        $ok = self::db()->execute($sql, $bind);
        if (preg_match('/^\s*(?:INSERT\s+(?:IGNORE\s+)?INTO|UPDATE|DELETE\s+FROM|REPLACE\s+INTO)\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
            \App\Core\Cache\Cache::tableChanged($m[1]);
        }
        return $ok;
    }

    private static int $txDepth = 0;

    /** Giao dich long nhau: chi BEGIN/COMMIT o lop ngoai cung; loi o bat ky lop nao se ROLLBACK toan bo. */
    public static function tx(callable $fn)
    {
        $db = self::db();
        if (self::$txDepth === 0) {
            $db->begin();
        }
        self::$txDepth++;
        try {
            $r = $fn();
        } catch (\Throwable $e) {
            self::$txDepth--;
            if (self::$txDepth === 0) {
                $db->rollback();
            }
            throw $e;
        }
        self::$txDepth--;
        if (self::$txDepth === 0) {
            $db->commit();
        }
        return $r;
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function uid(): ?int
    {
        return Di::getDefault()->getShared('auth')->id();
    }

    /** Tao chuoi "?,?,?" va mang bind cho menh de IN. */
    public static function in(array $values): array
    {
        $values = array_values($values);
        if (!$values) {
            return ['NULL', []];
        }
        return [implode(',', array_fill(0, count($values), '?')), $values];
    }

    /** Bang co cot deleted_at hay khong (bang nhat ky/giao dich cua workflow, approval khong xoa mem). */
    public static function hasSoftDelete(string $table): bool
    {
        static $cache = [];
        return $cache[$table] ??= (bool) self::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, 'deleted_at']);
    }

    public static function find(string $table, $id, bool $withDeleted = false): ?array
    {
        $sql = "SELECT * FROM `$table` WHERE id = ?" . ($withDeleted || !self::hasSoftDelete($table) ? '' : ' AND deleted_at IS NULL');
        return self::one($sql, [$id]);
    }

    public static function insert(string $table, array $data, bool $audit = true, bool $log = true): int
    {
        if ($audit) {
            $data['created_at'] = self::now();
            $data['created_by'] = self::uid();
        }
        $cols = array_keys($data);
        $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::exec($sql, array_values($data));
        $id = (int) self::db()->lastInsertId();
        if ($log) {
            Logger::data($table, $id, 'insert', null, self::find($table, $id, true));
        }
        return $id;
    }

    public static function update(string $table, $id, array $data, bool $audit = true, bool $log = true): void
    {
        $old = self::find($table, $id, true);
        if ($audit) {
            $data['updated_at'] = self::now();
            $data['updated_by'] = self::uid();
        }
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        self::exec("UPDATE `$table` SET $set WHERE id = ?", array_merge(array_values($data), [$id]));
        if ($log) {
            Logger::data($table, $id, 'update', $old, self::find($table, $id, true));
        }
    }

    public static function softDelete(string $table, $id): void
    {
        $old = self::find($table, $id, true);
        self::exec("UPDATE `$table` SET deleted_at = ?, deleted_by = ? WHERE id = ?", [self::now(), self::uid(), $id]);
        Logger::data($table, $id, 'delete', $old, self::find($table, $id, true));
    }

    public static function restore(string $table, $id): void
    {
        $old = self::find($table, $id, true);
        self::exec("UPDATE `$table` SET deleted_at = NULL, deleted_by = NULL, updated_at = ?, updated_by = ? WHERE id = ?", [self::now(), self::uid(), $id]);
        Logger::data($table, $id, 'restore', $old, self::find($table, $id, true));
    }

    /** Tat ca id con chau (kem chinh no) cua mot node to chuc. */
    public static function descendantIds(int $nodeId, bool $includeSelf = true): array
    {
        $path = self::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$nodeId]);
        if (!$path) {
            return $includeSelf ? [$nodeId] : [];
        }
        $rows = self::all('SELECT id FROM sys_org_nodes WHERE path LIKE ? AND deleted_at IS NULL', [self::likeEscape($path) . '%']);
        $ids = array_map(fn($r) => (int) $r['id'], $rows);
        return $includeSelf ? $ids : array_values(array_diff($ids, [$nodeId]));
    }

    public static function likeEscape(string $s): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
    }

    /**
     * Phan trang. $where la mang dieu kien AND (it nhat 1 phan tu).
     * @return array{rows:array,total:int,page:int,pages:int,per:int}
     */
    public static function page(string $select, string $from, array $where, array $bind, string $order, int $page, ?int $per = null): array
    {
        $per = $per ?: max(1, (int) Config::get('core.per_page', (string) di('config')['per_page']));
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) self::val("SELECT COUNT(*) FROM $from$w", $bind);
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $rows = self::all("SELECT $select FROM $from$w ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $bind);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
    }
}
