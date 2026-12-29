<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Thong bao dung chung (com_notification). Module nghiep vu goi:
 *   Notify::toUsers([3, 5], ['title' => '...', 'body' => '...', 'category' => 'business', 'link' => 'bsn001/products/view/9']);
 *   Notify::toAudience('role', $roleId, [...]);   // user | role | node | all
 * Moi loi gui thong bao deu duoc nuot (khong lam hong nghiep vu goi no).
 */
final class Notify
{
    public const CATEGORIES = ['business', 'task', 'approval', 'result', 'system'];
    public const LEVELS = ['info', 'success', 'warning', 'danger'];

    /**
     * @param int[] $userIds
     * @param array{title:string,body?:?string,category?:string,level?:string,link?:?string,source?:?string,ref_type?:?string,ref_id?:?int,audience_type?:string,audience_id?:?int,sender_id?:?int} $n
     * @return int id thong bao (0 neu khong co nguoi nhan / loi)
     */
    public static function toUsers(array $userIds, array $n): int
    {
        try {
            $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
            if (!$userIds || trim((string) ($n['title'] ?? '')) === '') {
                return 0;
            }
            // chi gui cho tai khoan con hoat dong
            [$ph, $bind] = Repo::in($userIds);
            $userIds = array_map('intval', array_column(Repo::all("SELECT id FROM sys_user_users WHERE id IN ($ph) AND status = 'active' AND deleted_at IS NULL", $bind), 'id'));
            if (!$userIds) {
                return 0;
            }
            $cat = in_array($n['category'] ?? '', self::CATEGORIES, true) ? $n['category'] : 'system';
            $lvl = in_array($n['level'] ?? '', self::LEVELS, true) ? $n['level'] : 'info';
            $link = isset($n['link']) ? ltrim(trim((string) $n['link']), '/') : null;
            if ($link !== null && ($link === '' || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $link) || str_starts_with($link, '//'))) {
                $link = null; // chi cho phep duong dan noi bo
            }
            $aud = in_array($n['audience_type'] ?? '', ['system', 'user', 'role', 'node', 'all'], true) ? $n['audience_type'] : 'system';
            $nid = Repo::tx(function () use ($userIds, $n, $cat, $lvl, $link, $aud): int {
                $id = Repo::insert('com_notification_notifications', [
                    'category' => $cat, 'level' => $lvl, 'title' => mb_substr(trim((string) $n['title']), 0, 200),
                    'body' => isset($n['body']) && $n['body'] !== '' ? (string) $n['body'] : null, 'link' => $link,
                    'msg_key' => $n['msg_key'] ?? null, 'msg_params' => isset($n['msg_params']) ? json_encode($n['msg_params'], JSON_UNESCAPED_UNICODE) : null,
                    'source' => $n['source'] ?? null, 'ref_type' => $n['ref_type'] ?? null, 'ref_id' => $n['ref_id'] ?? null,
                    'audience_type' => $aud, 'audience_id' => $n['audience_id'] ?? null, 'recipient_count' => count($userIds),
                ], true, false);
                if (array_key_exists('sender_id', $n)) {
                    Repo::exec('UPDATE com_notification_notifications SET created_by = ? WHERE id = ?', [$n['sender_id'], $id]);
                }
                $now = Repo::now();
                foreach (array_chunk($userIds, 200) as $chunk) {
                    $vals = implode(',', array_fill(0, count($chunk), '(?,?,?)'));
                    $bind = [];
                    foreach ($chunk as $u) {
                        array_push($bind, $id, $u, $now);
                    }
                    Repo::exec("INSERT INTO com_notification_recipients (notification_id, user_id, created_at) VALUES $vals", $bind);
                }
                return $id;
            });
            try { // email kem theo (sys_email): loi gui mail khong anh huong thong bao
                \App\Core\Mail\Mail::fromNotification($userIds, $n, $cat, $link, $nid);
            } catch (\Throwable $e) {
                @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] NOTIFY-MAIL: ' . $e->getMessage() . "\n", FILE_APPEND);
            }
            return $nid;
        } catch (\Throwable $e) {
            @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] NOTIFY: ' . $e->getMessage() . "\n", FILE_APPEND);
            return 0;
        }
    }

    /** Nguoi nhan theo doi tuong: user | role | node (kem don vi con) | all. @return int[] */
    public static function audienceUsers(string $type, ?int $id): array
    {
        switch ($type) {
            case 'all':
                return array_map('intval', array_column(Repo::all("SELECT id FROM sys_user_users WHERE status = 'active' AND deleted_at IS NULL"), 'id'));
            case 'role':
                return array_map('intval', array_column(Repo::all(
                    "SELECT DISTINCT ur.user_id AS id FROM sys_acl_user_roles ur JOIN sys_user_users u ON u.id = ur.user_id AND u.status = 'active' AND u.deleted_at IS NULL
                      WHERE ur.role_id = ? AND ur.deleted_at IS NULL", [$id]), 'id'));
            case 'node':
            case 'user':
                return Approvers::candidates($type, $id);
        }
        return [];
    }

    public static function toAudience(string $type, ?int $id, array $n): int
    {
        return self::toUsers(self::audienceUsers($type, $id), $n + ['audience_type' => $type, 'audience_id' => $id]);
    }

    /**
     * Thong bao he thong da dich: tieu de/noi dung lay tu khoa $key.title / $key.body theo ngon ngu cua nguoi doc.
     * Bat buoc co ban dich vi (luu lam du phong).
     */
    public static function event(array $userIds, string $key, array $params, array $opt = []): int
    {
        return self::toUsers($userIds, $opt + [
            'title' => t($key . '.title', $params), 'body' => t($key . '.body', $params), 'msg_key' => $key, 'msg_params' => $params,
        ]);
    }

    /** Tieu de/noi dung hien thi (dich theo ngon ngu hien tai neu la thong bao he thong). @return array{0:string,1:string} */
    public static function text(array $n): array
    {
        if (!empty($n['msg_key'])) {
            $p = json_decode((string) $n['msg_params'], true) ?: [];
            return [t($n['msg_key'] . '.title', $p), t($n['msg_key'] . '.body', $p)];
        }
        return [(string) $n['title'], (string) ($n['body'] ?? '')];
    }

    // ------------------------------------------------------------------ hop thu
    public static function unreadCount(int $userId): int
    {
        return (int) Repo::val('SELECT COUNT(*) FROM com_notification_recipients r JOIN com_notification_notifications n ON n.id = r.notification_id AND n.deleted_at IS NULL
                                 WHERE r.user_id = ? AND r.read_at IS NULL AND r.hidden_at IS NULL', [$userId]);
    }

    public static function latest(int $userId, int $limit = 6): array
    {
        return Repo::all("SELECT n.*, r.id AS rid, r.read_at FROM com_notification_recipients r JOIN com_notification_notifications n ON n.id = r.notification_id AND n.deleted_at IS NULL
                           WHERE r.user_id = ? AND r.hidden_at IS NULL ORDER BY n.id DESC LIMIT " . (int) $limit, [$userId]);
    }

    public static function markRead(int $userId, ?int $notificationId = null): void
    {
        $sql = 'UPDATE com_notification_recipients SET read_at = ? WHERE user_id = ? AND read_at IS NULL';
        $bind = [Repo::now(), $userId];
        if ($notificationId) {
            $sql .= ' AND notification_id = ?';
            $bind[] = $notificationId;
        }
        Repo::exec($sql, $bind);
    }
}
