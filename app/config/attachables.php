<?php
declare(strict_types=1);

use App\Core\Approval;
use App\Core\Repo;

/**
 * Dang ky doi tuong co the dinh kem tap tin (sys010).
 * ref_type (thuong la ten bang) => [
 *   'view' => fn(int $id, int $uid): bool   // duoc xem/tai tap tin dinh kem
 *   'edit' => fn(int $id, int $uid): bool   // duoc them/xoa tap tin dinh kem
 *   'node' => fn(int $id): int              // node don vi cua ban ghi cha (luu vao tap tin)
 * ]
 * Module nghiep vu chi can them 1 muc o day roi nhung partial 'partials/attachments' vao view.
 */
return [
    'sys007requests' => [
        'view' => static function (int $id, int $uid): bool {
            $r = Repo::one('SELECT requester_id, node_id FROM sys007requests WHERE id = ?', [$id]);
            if (!$r) {
                return false;
            }
            if ((int) $r['requester_id'] === $uid) {
                return true;
            }
            if ($r['node_id'] && di('acl')->canNode('sys007.requests.view', (int) $r['node_id'])) {
                return true;
            }
            foreach (Approval::inbox($uid) as $row) {
                if ((int) $row['id'] === $id) {
                    return true;
                }
            }
            return (bool) Repo::val('SELECT COUNT(*) FROM sys007history WHERE request_id = ? AND user_id = ?', [$id, $uid]);
        },
        'edit' => static function (int $id, int $uid): bool {
            $r = Repo::one('SELECT requester_id, node_id, status FROM sys007requests WHERE id = ?', [$id]);
            if (!$r) {
                return false;
            }
            if ((int) $r['requester_id'] === $uid && in_array($r['status'], ['pending', 'revision'], true)) {
                return true;
            }
            return $r['node_id'] && di('acl')->canNode('sys007.requests.edit', (int) $r['node_id']);
        },
        'node' => static fn (int $id): int => (int) Repo::val('SELECT node_id FROM sys007requests WHERE id = ?', [$id]),
    ],
    // tep cua phien ban tai lieu (sys011): thua huong quyen tu tai lieu
    'sys011versions' => [
        'view' => static fn (int $id, int $uid): bool => \App\Core\Documents::forVersion($id, $uid, 'view'),
        'edit' => static fn (int $id, int $uid): bool => \App\Core\Documents::forVersion($id, $uid, 'edit'),
        'node' => static fn (int $id): int => (int) Repo::val('SELECT d.node_id FROM sys011versions v JOIN sys011documents d ON d.id = v.document_id WHERE v.id = ?', [$id]),
    ],
    // tep nguon / ket qua cua cong viec nhap xuat (sys012): chi nguoi tao (hoac super admin) xem
    'sys012jobs' => [
        'view' => static fn (int $id, int $uid): bool => (bool) Repo::val('SELECT COUNT(*) FROM sys012jobs WHERE id = ? AND created_by = ?', [$id, $uid]),
        'edit' => null,
        'node' => static fn (int $id): int => 0,
    ],
];
