<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Quan ly tap tin tap trung (com_file).
 *   $id = Files::store($_FILES-like array, ['node_id' => 5, 'ref_type' => 'bsn001orders', 'ref_id' => 9]);
 *   Files::forRef('bsn001orders', 9);   Files::can($file, 'download');
 * Tap tin luu ngoai thu muc public (storage/files), ten ngau nhien, chi tai qua controller co kiem tra quyen.
 */
final class Files
{
    public const LEVEL = ['view' => 1, 'download' => 2, 'manage' => 3];
    /** Duoi tep luon bi chan (ma thuc thi / cau hinh may chu). */
    private const BLOCKED = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py', 'rb', 'asp', 'aspx', 'jsp',
        'exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'scr', 'vbs', 'vbe', 'ps1', 'sh', 'jar', 'htaccess', 'htpasswd', 'ini', 'lnk', 'so'];
    /** Duoi tep xem truc tiep duoc tren trinh duyet (mime co dinh, khong tin mime nguoi dung). */
    public const INLINE = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'pdf' => 'application/pdf', 'txt' => 'text/plain; charset=utf-8', 'csv' => 'text/plain; charset=utf-8'];
    /** Duoi tep -> tien to mime hop le (chong doi duoi). */
    private const MIME_OK = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
        'pdf' => ['application/pdf'], 'txt' => ['text/'], 'csv' => ['text/', 'application/csv'], 'json' => ['text/', 'application/json'],
        'docx' => ['application/vnd.openxmlformats', 'application/zip', 'application/octet-stream'], 'xlsx' => ['application/vnd.openxmlformats', 'application/zip', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats', 'application/zip', 'application/octet-stream'], 'zip' => ['application/zip', 'application/x-zip', 'application/octet-stream'],
    ];

    public static function root(): string
    {
        return BASE_PATH . '/storage/files';
    }

    public static function ext(string $name): string
    {
        return strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
    }

    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? '';
        $name = trim($name);
        return mb_substr($name === '' ? 'file' : $name, 0, 200);
    }

    /** Loai tap tin theo duoi (dang hoat dong). */
    public static function typeFor(string $ext): ?array
    {
        foreach (Repo::all("SELECT * FROM com_file_types WHERE status = 'active' AND deleted_at IS NULL ORDER BY id") as $t) {
            if (in_array($ext, array_map('trim', explode(',', strtolower((string) $t['extensions']))), true)) {
                return $t;
            }
        }
        return null;
    }

    public static function maxUploadBytes(): int
    {
        $v = static function (string $s): int {
            $n = (int) $s;
            return match (strtolower(substr(trim($s), -1))) {'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n};
        };
        return min($v((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX, $v((string) ini_get('post_max_size')) ?: PHP_INT_MAX);
    }

    /**
     * Luu mot tep tai len. @param array{tmp_name:string,name:string,size:int,error:int} $up
     * @param array{node_id?:?int,visibility?:string,ref_type?:?string,ref_id?:?int,title?:?string,description?:?string,owner_id?:?int} $opt
     * @throws \RuntimeException thong bao da dich
     */
    public static function store(array $up, array $opt = []): int
    {
        $err = (int) ($up['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => t('fl.err.too_big_server', ['max' => self::fmt(self::maxUploadBytes())]),
                UPLOAD_ERR_NO_FILE => t('fl.err.no_file'),
                default => t('fl.err.upload_failed'),
            });
        }
        if (!is_uploaded_file($up['tmp_name']) && empty($opt['_trusted_tmp'])) {
            throw new \RuntimeException(t('fl.err.upload_failed'));
        }
        return self::persist($up['tmp_name'], self::cleanName((string) $up['name']), $opt, true);
    }

    /** Luu noi dung do he thong tao (bao cao xuat ra...). */
    public static function storeContent(string $bytes, string $name, array $opt = []): int
    {
        $tmp = tempnam(sys_get_temp_dir(), 'f10');
        file_put_contents($tmp, $bytes);
        try {
            return self::persist($tmp, self::cleanName($name), $opt, false);
        } finally {
            @unlink($tmp);
        }
    }

    private static function persist(string $tmp, string $name, array $opt, bool $uploaded): int
    {
        $ext = self::ext($name);
        if ($ext === '' || in_array($ext, self::BLOCKED, true) || preg_match('/\.(php\d?|phtml|phar)(\.|$)/i', $name)) {
            throw new \RuntimeException(t('fl.err.blocked_ext', ['ext' => $ext ?: '-']));
        }
        $type = self::typeFor($ext);
        if (!$type && !$uploaded && !empty($opt['_system'])) { // tep do he thong tao (bao cao xuat): khong phu thuoc danh sach loai cho phep
            $type = ['id' => null, 'name' => 'system', 'max_size_kb' => 1048576];
        }
        if (!$type) {
            throw new \RuntimeException(t('fl.err.type_not_allowed', ['ext' => $ext]));
        }
        $size = (int) filesize($tmp);
        if ($size <= 0) {
            throw new \RuntimeException(t('fl.err.empty'));
        }
        if ($size > (int) $type['max_size_kb'] * 1024) {
            throw new \RuntimeException(t('fl.err.too_big', ['max' => self::fmt((int) $type['max_size_kb'] * 1024), 'type' => $type['name']]));
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';
        if (isset(self::MIME_OK[$ext])) {
            $ok = false;
            foreach (self::MIME_OK[$ext] as $p) {
                $ok = $ok || str_starts_with($mime, $p);
            }
            if (!$ok) {
                throw new \RuntimeException(t('fl.err.mime_mismatch', ['ext' => $ext, 'mime' => $mime]));
            }
        }
        $rel = date('Y/m') . '/' . bin2hex(random_bytes(16));
        $dir = self::root() . '/' . dirname($rel);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException(t('fl.err.storage'));
        }
        $dest = self::root() . '/' . $rel;
        $moved = $uploaded && is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
        if (!$moved) {
            throw new \RuntimeException(t('fl.err.storage'));
        }
        @chmod($dest, 0664);
        $uid = Repo::uid();
        try {
            $id = Repo::insert('com_file_files', [
                'type_id' => $type['id'], 'original_name' => $name, 'ext' => $ext, 'mime' => $mime, 'size' => $size,
                'sha256' => hash_file('sha256', $dest), 'stored_path' => $rel,
                'title' => $opt['title'] ?? null, 'description' => $opt['description'] ?? null,
                'node_id' => $opt['node_id'] ?? null, 'owner_id' => $opt['owner_id'] ?? $uid,
                'visibility' => $opt['visibility'] ?? 'private', 'ref_type' => $opt['ref_type'] ?? null, 'ref_id' => $opt['ref_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            @unlink($dest);
            throw $e;
        }
        self::log($id, 'upload');
        return $id;
    }

    public static function fmt(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        return $bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B';
    }

    public static function log(int $fileId, string $action): void
    {
        try {
            Repo::exec('INSERT INTO com_file_access_logs (file_id, user_id, action, ip, created_at) VALUES (?, ?, ?, ?, ?)', [$fileId, Repo::uid(), $action, Auth::clientIp(), Repo::now()]);
        } catch (\Throwable $e) {
        }
    }

    public static function fullPath(array $file): string
    {
        return self::root() . '/' . $file['stored_path'];
    }

    // ------------------------------------------------------------------ quyen truy cap
    /** Muc quyen cao nhat cua nguoi dung tren tap tin: 0 (khong), 1 view, 2 download, 3 manage. */
    public static function level(array $f, ?int $uid = null): int
    {
        $uid ??= (int) di('auth')->id();
        if (!$uid) {
            return 0;
        }
        $acl = di('acl');
        $best = 0;
        if ($acl->isSuper() || (int) $f['owner_id'] === $uid) {
            return 3;
        }
        $node = $f['node_id'] ? (int) $f['node_id'] : null;
        if ($node !== null) {
            if ($acl->canNode('com_file.files.edit', $node) || $acl->canNode('com_file.files.delete', $node)) {
                return 3;
            }
            if ($acl->canNode('com_file.files.view', $node)) {
                $best = 2;
            }
        } elseif ($acl->scope('com_file.files.view') === null) {
            $best = 2;
        }
        if ($f['visibility'] === 'all') {
            $best = max($best, 2);
        } elseif ($f['visibility'] === 'node' && Access::inNodeTree($uid, $node)) {
            $best = max($best, 2);
        }
        foreach (Repo::all('SELECT * FROM com_file_acl WHERE file_id = ?', [$f['id']]) as $a) {
            if (Access::matches($a, $uid)) {
                $best = max($best, self::LEVEL[$a['level']]);
            }
        }
        if ($f['ref_type'] && $best < 3) {
            $best = max($best, self::refLevel($f['ref_type'], (int) $f['ref_id'], $uid));
        }
        return $best;
    }

    public static function can(array $f, string $need, ?int $uid = null): bool
    {
        return self::level($f, $uid) >= self::LEVEL[$need];
    }

    /** Dinh kem thua huong quyen tu ban ghi cha (app/config/attachables.php). */
    private static function refLevel(string $type, int $id, int $uid): int
    {
        $def = (require APP_PATH . '/config/attachables.php')[$type] ?? null;
        if (!$def) {
            return 0;
        }
        return !empty($def['edit']) && $def['edit']($id, $uid) ? 3 : (!empty($def['view']) && $def['view']($id, $uid) ? 2 : 0);
    }

    public static function refAllowed(string $type, int $id, string $mode, ?int $uid = null): bool
    {
        $def = (require APP_PATH . '/config/attachables.php')[$type] ?? null;
        return $def && !empty($def[$mode]) && (bool) $def[$mode]($id, $uid ?? (int) di('auth')->id());
    }

    /** Dieu kien SQL danh sach tap tin nguoi dung duoc thay (alias t). @return array{0:string,1:array} */
    public static function visibleSql(int $uid): array
    {
        $acl = di('acl');
        if ($acl->isSuper()) {
            return ['1=1', []];
        }
        $or = ['t.owner_id = ?'];
        $bind = [$uid];
        [$sw, $sb] = $acl->scopeSql('com_file.files.view', 't.node_id');
        if ($acl->scope('com_file.files.view') === null) {
            $or[] = '1=1';
        } else {
            $or[] = "($sw AND t.node_id IS NOT NULL)";
            $bind = array_merge($bind, $sb);
        }
        $nodes = Access::context($uid)['nodes'];
        $or[] = "(t.visibility = 'all' AND t.ref_type IS NULL)";
        if ($nodes) {
            [$ph, $nb] = Repo::in($nodes);
            $or[] = "(t.visibility = 'node' AND t.ref_type IS NULL AND t.node_id IN ($ph))";
            $bind = array_merge($bind, $nb);
        }
        [$ae, $ab] = Access::aclExists('com_file_acl', 'file_id', 't', $uid);
        $or[] = $ae;
        return ['(' . implode(' OR ', $or) . ')', array_merge($bind, $ab)];
    }

    // ------------------------------------------------------------------ dinh kem
    /** Tap tin dinh kem cua mot ban ghi (da loc theo quyen xem cua nguoi dung). */
    public static function forRef(string $type, int $id, ?int $uid = null): array
    {
        $uid ??= (int) di('auth')->id();
        $out = [];
        foreach (Repo::all('SELECT f.*, u.username AS owner_name FROM com_file_files f LEFT JOIN sys_user_users u ON u.id = f.owner_id WHERE f.ref_type = ? AND f.ref_id = ? AND f.deleted_at IS NULL ORDER BY f.id', [$type, $id]) as $f) {
            if (self::can($f, 'view', $uid)) {
                $out[] = $f;
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ phat tep
    /** Phat tep ra trinh duyet (da kiem tra quyen o noi goi). */
    public static function stream(array $f, bool $inline): void
    {
        $path = self::fullPath($f);
        if (!is_file($path)) {
            http_response_code(404);
            echo 'Not found';
            exit;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        $inlineType = self::INLINE[$f['ext']] ?? null;
        $inline = $inline && $inlineType !== null;
        $name = str_replace(['"', "\r", "\n"], '', $f['original_name']);
        header('Content-Type: ' . ($inline ? $inlineType : 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"; filename*=UTF-8\'\'' . rawurlencode($f['original_name']));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox");
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
