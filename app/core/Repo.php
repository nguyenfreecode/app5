<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Db\Enum;
use Phalcon\Di\Di;

/**
 * Lop truy cap du lieu dung chung: audit, xoa mem, ghi Data Change Log (sys005) tu dong.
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

    public static function val(string $sql, array $bind = [])
    {
        $row = self::one($sql, $bind);
        return $row === null ? null : reset($row);
    }

    public static function exec(string $sql, array $bind = []): bool
    {
        return self::db()->execute($sql, $bind);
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

    public static function find(string $table, $id, bool $withDeleted = false): ?array
    {
        $sql = "SELECT * FROM `$table` WHERE id = ?" . ($withDeleted ? '' : ' AND deleted_at IS NULL');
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
        $path = self::val('SELECT path FROM sys002nodes WHERE id = ?', [$nodeId]);
        if (!$path) {
            return $includeSelf ? [$nodeId] : [];
        }
        $rows = self::all('SELECT id FROM sys002nodes WHERE path LIKE ? AND deleted_at IS NULL', [self::likeEscape($path) . '%']);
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
        $per = $per ?: (int) di('config')['per_page'];
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) self::val("SELECT COUNT(*) FROM $from$w", $bind);
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $rows = self::all("SELECT $select FROM $from$w ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $bind);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
    }
}
