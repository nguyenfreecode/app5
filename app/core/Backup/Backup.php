<?php
declare(strict_types=1);

namespace App\Core\Backup;

use App\Core\Notify;
use App\Core\Repo;

/**
 * Sao luu & phuc hoi (sys_backup). Ban sao luu = 1 tep ZIP trong storage/backups gom:
 *   database.sql (dump thuan PHP, moi lenh 1 dong, ket thuc bang "-- END OF DUMP"), files/ (storage/files), manifest.json (sha256 tung phan).
 * Bang sys_backup* khong nam trong dump de lich su sao luu con nguyen sau khi phuc hoi.
 */
final class Backup
{
    public const TYPES = ['db', 'files', 'full'];
    private const END = '-- END OF DUMP';
    private static $lock = null;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    public static function tmp(): string
    {
        $d = BASE_PATH . '/storage/tmp';
        is_dir($d) || @mkdir($d, 0775, true);
        return $d;
    }

    public static function path(string $name): string
    {
        return self::dir() . '/' . basename($name);
    }

    // ------------------------------------------------------------------ ket noi / khoa
    public static function pdo(?string $dbname = null): \PDO
    {
        $c = di('config')['db'];
        $dsn = 'mysql:host=' . $c['host'] . ';port=' . ($c['port'] ?? 3306) . ($dbname === '' ? '' : ';dbname=' . ($dbname ?? $c['dbname'])) . ';charset=' . ($c['charset'] ?? 'utf8mb4');
        return new \PDO($dsn, $c['username'], $c['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false, \PDO::ATTR_EMULATE_PREPARES => true]);
    }

    /** Chi cho phep 1 tien trinh sao luu/phuc hoi cung luc. */
    private static function lock(): bool
    {
        if (self::$lock) {
            return true;
        }
        $f = @fopen(self::tmp() . '/backup.lock', 'c');
        if (!$f || !flock($f, LOCK_EX | LOCK_NB)) {
            return false;
        }
        self::$lock = $f;
        return true;
    }

    private static function unlock(): void
    {
        if (self::$lock) {
            flock(self::$lock, LOCK_UN);
            fclose(self::$lock);
            self::$lock = null;
        }
    }

    public static function freeSpace(): int
    {
        return (int) @disk_free_space(self::dir());
    }

    private static function estimate(string $type): int
    {
        $n = 0;
        if ($type !== 'files') {
            $n += (int) Repo::val('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()');
        }
        if ($type !== 'db') {
            foreach (self::fileList() as $f) {
                $n += $f['size'];
            }
        }
        return $n;
    }

    // ------------------------------------------------------------------ dump
    /** @return string[] */
    public static function tables(\PDO $pdo): array
    {
        $out = [];
        foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_NUM) as $r) {
            if (!preg_match('/^sys_backup/', $r[0])) {
                $out[] = $r[0];
            }
        }
        sort($out);
        return $out;
    }

    /** @return array{tables:array<string,int>,rows:int} */
    public static function dumpDb(string $path): array
    {
        $pdo = self::pdo();
        $fh = fopen($path, 'wb');
        if (!$fh) {
            throw new \RuntimeException('Cannot write dump');
        }
        fwrite($fh, "-- App5 dump " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
        $info = [];
        $total = 0;
        foreach (self::tables($pdo) as $t) {
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = (string) $pdo->query("SHOW CREATE TABLE $q")->fetch(\PDO::FETCH_NUM)[1];
            fwrite($fh, "-- TABLE $t\nDROP TABLE IF EXISTS $q;\n" . preg_replace('/\s*\R\s*/', ' ', $create) . ";\n");
            $n = 0;
            $buf = [];
            $cols = null;
            $st = $pdo->query("SELECT * FROM $q");
            while ($row = $st->fetch(\PDO::FETCH_NUM)) {
                if ($cols === null) {
                    $cols = '(' . implode(',', array_map(fn($i) => '`' . str_replace('`', '``', $st->getColumnMeta($i)['name']) . '`', array_keys($row))) . ')';
                }
                $buf[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                $n++;
                if (count($buf) >= 200) {
                    fwrite($fh, "INSERT INTO $q $cols VALUES " . implode(',', $buf) . ";\n");
                    $buf = [];
                }
            }
            if ($buf) {
                fwrite($fh, "INSERT INTO $q $cols VALUES " . implode(',', $buf) . ";\n");
            }
            $st->closeCursor();
            $info[$t] = $n;
            $total += $n;
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n" . self::END . "\n");
        fclose($fh);
        return ['tables' => $info, 'rows' => $total];
    }

    /** @return array<int,array{path:string,abs:string,size:int}> */
    public static function fileList(): array
    {
        $root = realpath(BASE_PATH . '/storage/files');
        $out = [];
        if (!$root) {
            return $out;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && !$f->isLink()) {
                $out[] = ['path' => str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1)), 'abs' => $f->getPathname(), 'size' => (int) $f->getSize()];
            }
        }
        usort($out, fn($a, $b) => strcmp($a['path'], $b['path']));
        return $out;
    }

    // ------------------------------------------------------------------ tao ban sao luu
    /** @return array{0:bool,1:string,2:int} ok, thong bao, id ban sao luu */
    public static function create(string $type, string $trigger = 'manual', ?int $scheduleId = null, ?string $note = null): array
    {
        if (!in_array($type, self::TYPES, true)) {
            return [false, 'Invalid type', 0];
        }
        @set_time_limit(0);
        @ignore_user_abort(true);
        if (!self::lock()) {
            return [false, t('bk.err.busy'), 0];
        }
        $id = 0;
        $tmp = null;
        try {
            $need = (int) (self::estimate($type) / 2) + 10 * 1048576;
            if (self::freeSpace() > 0 && self::freeSpace() < $need) {
                return [false, t('bk.err.disk'), 0];
            }
            $id = Repo::insert('sys_backup_backups', ['backup_type' => $type, 'trigger_type' => $trigger, 'schedule_id' => $scheduleId, 'status' => 'running', 'note' => $note ? mb_substr($note, 0, 300) : null,
                'started_at' => Repo::now()], true, false);
            $name = sprintf('backup_%s_%s_%s.zip', $type, date('Ymd_His'), bin2hex(random_bytes(3)));
            $zipPath = self::path($name);
            $manifest = ['format' => 1, 'app' => 'app5', 'created_at' => date('c'), 'type' => $type, 'db' => null, 'files' => []];
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Cannot create zip');
            }
            $tables = $rows = $nfiles = null;
            if ($type !== 'files') {
                $tmp = self::tmp() . '/dump_' . bin2hex(random_bytes(4)) . '.sql';
                $d = self::dumpDb($tmp);
                $manifest['db'] = ['entry' => 'database.sql', 'sha256' => hash_file('sha256', $tmp), 'size' => filesize($tmp), 'tables' => $d['tables'], 'rows' => $d['rows']];
                $zip->addFile($tmp, 'database.sql');
                $tables = count($d['tables']);
                $rows = $d['rows'];
            }
            if ($type !== 'db') {
                foreach (self::fileList() as $f) {
                    $manifest['files'][] = ['path' => $f['path'], 'size' => $f['size'], 'sha256' => hash_file('sha256', $f['abs'])];
                    $zip->addFile($f['abs'], 'files/' . $f['path']);
                }
                $nfiles = count($manifest['files']);
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
            if (($pw = Keys::current()) !== '') {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    if (!$zip->setEncryptionIndex($i, \ZipArchive::EM_AES_256, $pw)) {
                        throw new \RuntimeException('Cannot encrypt backup');
                    }
                }
            }
            if (!$zip->close()) {
                throw new \RuntimeException('Cannot finalize zip (disk full?)');
            }
            Repo::exec("UPDATE sys_backup_backups SET status = 'completed', file_name = ?, size_bytes = ?, sha256 = ?, table_count = ?, row_count = ?, file_count = ?, finished_at = ?, message = NULL WHERE id = ?",
                [$name, filesize($zipPath), hash_file('sha256', $zipPath), $tables, $rows, $nfiles, Repo::now(), $id]);
            return [true, $name, $id];
        } catch (\Throwable $e) {
            if ($id) {
                Repo::exec("UPDATE sys_backup_backups SET status = 'failed', message = ?, finished_at = ? WHERE id = ?", [mb_substr($e->getMessage(), 0, 480), Repo::now(), $id]);
            }
            if (isset($zipPath) && is_file($zipPath)) {
                @unlink($zipPath);
            }
            return [false, $e->getMessage(), $id];
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
            self::unlock();
        }
    }

    // ------------------------------------------------------------------ kiem tra toan ven
    /** Ban sao luu co ma hoa: thu lan luot cac mat khau da luu. @return bool mo duoc noi dung */
    private static function unlockZip(\ZipArchive $zip, string $extra = ''): bool
    {
        $st = $zip->numFiles ? $zip->statIndex(0) : false;
        if (!$st || empty($st['encryption_method'])) {
            return true;
        }
        foreach (array_filter(array_merge([$extra], Keys::load()['ring']), 'strlen') as $pw) {
            $zip->setPassword($pw);
            if ($zip->getFromName('manifest.json') !== false) {
                if ($pw === $extra) {
                    Keys::add($pw);
                }
                return true;
            }
        }
        return false;
    }

    public static function readManifest(\ZipArchive $zip): ?array
    {
        $j = $zip->getFromName('manifest.json');
        $m = $j === false ? null : json_decode($j, true);
        return is_array($m) && ($m['format'] ?? 0) === 1 && in_array($m['type'] ?? '', self::TYPES, true) ? $m : null;
    }

    /** sha256 + dem dong cua 1 muc trong zip (doc theo dong de khong ton bo nho). */
    private static function scanEntry(\ZipArchive $zip, string $entry): ?array
    {
        $s = $zip->getStream($entry);
        if (!$s) {
            return null;
        }
        $h = hash_init('sha256');
        $creates = 0;
        $last = '';
        $size = 0;
        while (($line = fgets($s, 1 << 20)) !== false) {
            hash_update($h, $line);
            $size += strlen($line);
            if (strncmp($line, 'CREATE TABLE ', 13) === 0) {
                $creates++;
            }
            if (($tl = rtrim($line)) !== '') {
                $last = strlen($tl) > 100 ? '' : $tl;
            }
        }
        fclose($s);
        return ['sha256' => hash_final($h), 'size' => $size, 'creates' => $creates, 'last' => $last];
    }

    /** @return array{0:bool,1:string} */
    public static function checkArchive(string $path, ?string $expectSha = null, bool $deep = false): array
    {
        if (!is_file($path)) {
            return [false, t('bk.err.missing_file')];
        }
        if ($expectSha && !hash_equals($expectSha, hash_file('sha256', $path))) {
            return [false, t('bk.err.sha_mismatch')];
        }
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            return [false, t('bk.err.bad_zip')];
        }
        try {
            if (!self::unlockZip($zip)) {
                return [false, t('bk.err.password')];
            }
            $m = self::readManifest($zip);
            if (!$m) {
                return [false, t('bk.err.no_manifest')];
            }
            $parts = [];
            if ($m['db']) {
                $r = self::scanEntry($zip, 'database.sql');
                if (!$r || !hash_equals((string) $m['db']['sha256'], $r['sha256'])) {
                    return [false, t('bk.err.entry_sha', ['f' => 'database.sql'])];
                }
                if ($r['last'] !== self::END || $r['creates'] !== count($m['db']['tables'])) {
                    return [false, t('bk.err.dump_incomplete')];
                }
                $parts[] = count($m['db']['tables']) . ' ' . t('bk.tables') . ', ' . $m['db']['rows'] . ' ' . t('bk.rows');
            }
            foreach ($m['files'] as $f) {
                $r = self::scanFile($zip, 'files/' . $f['path']);
                if ($r !== $f['sha256']) {
                    return [false, t('bk.err.entry_sha', ['f' => $f['path']])];
                }
            }
            if ($m['files'] || $m['type'] !== 'db') {
                $parts[] = count($m['files']) . ' ' . t('bk.files');
            }
        } finally {
            $zip->close();
        }
        if ($deep && $m['db']) {
            [$ok, $msg] = self::deepCheck($path, $m);
            if (!$ok) {
                return [false, $msg];
            }
            $parts[] = t('bk.deep_ok');
        }
        return [true, implode('; ', $parts)];
    }

    private static function scanFile(\ZipArchive $zip, string $entry): ?string
    {
        $s = $zip->getStream($entry);
        if (!$s) {
            return null;
        }
        $h = hash_init('sha256');
        while (!feof($s)) {
            hash_update($h, (string) fread($s, 1 << 20));
        }
        fclose($s);
        return hash_final($h);
    }

    /** Kiem tra sau: nap thu vao CSDL tam roi doi chieu so dong tung bang. */
    private static function deepCheck(string $path, array $m): array
    {
        $tmpDb = 'app5_verify_' . bin2hex(random_bytes(4));
        $dump = null;
        try {
            $root = self::pdo('');
            $root->exec("CREATE DATABASE `$tmpDb` CHARACTER SET utf8mb4");
        } catch (\Throwable $e) {
            return [false, t('bk.err.deep_nodb') . ': ' . mb_substr($e->getMessage(), 0, 200)];
        }
        try {
            $dump = self::extractDump($path);
            $pdo = self::pdo($tmpDb);
            self::runDump($pdo, $dump);
            foreach ($m['db']['tables'] as $t => $n) {
                $c = (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $t) . '`')->fetchColumn();
                if ($c !== (int) $n) {
                    return [false, t('bk.err.deep_rows', ['t' => $t, 'a' => $c, 'b' => $n])];
                }
            }
            return [true, 'OK'];
        } catch (\Throwable $e) {
            return [false, t('bk.err.deep_fail') . ': ' . mb_substr($e->getMessage(), 0, 300)];
        } finally {
            try {
                $root->exec("DROP DATABASE IF EXISTS `$tmpDb`");
            } catch (\Throwable $e) {
            }
            if ($dump && is_file($dump)) {
                @unlink($dump);
            }
        }
    }

    /** @return array{0:bool,1:string} */
    public static function verify(int $id, bool $deep = false): array
    {
        $b = Repo::find('sys_backup_backups', $id);
        if (!$b || $b['status'] !== 'completed' || !$b['file_name']) {
            return [false, t('bk.err.missing_file')];
        }
        @set_time_limit(0);
        [$ok, $msg] = self::checkArchive(self::path($b['file_name']), $b['sha256'], $deep);
        Repo::exec('UPDATE sys_backup_backups SET verify_status = ?, verify_message = ?, verified_at = ?, verify_deep = ? WHERE id = ?', [$ok ? 'ok' : 'failed', mb_substr($msg, 0, 480), Repo::now(), $deep ? 1 : 0, $id]);
        return [$ok, $msg];
    }

    // ------------------------------------------------------------------ phuc hoi
    private static function extractDump(string $path): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException(t('bk.err.bad_zip'));
        }
        if (!self::unlockZip($zip)) {
            throw new \RuntimeException(t('bk.err.password'));
        }
        $out = self::tmp() . '/restore_' . bin2hex(random_bytes(4)) . '.sql';
        $s = $zip->getStream('database.sql');
        if (!$s) {
            $zip->close();
            throw new \RuntimeException(t('bk.err.no_db'));
        }
        $o = fopen($out, 'wb');
        stream_copy_to_stream($s, $o);
        fclose($o);
        fclose($s);
        $zip->close();
        return $out;
    }

    private static function runDump(\PDO $pdo, string $file): void
    {
        $fh = fopen($file, 'rb');
        $ended = false;
        while (($line = fgets($fh)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === '') {
                continue;
            }
            if ($line === self::END) {
                $ended = true;
                break;
            }
            if (strncmp($line, '--', 2) === 0) {
                continue;
            }
            $pdo->exec($line);
        }
        fclose($fh);
        if (!$ended) {
            throw new \RuntimeException(t('bk.err.dump_incomplete'));
        }
    }

    private static function rrmdir(string $d): void
    {
        if (!is_dir($d)) {
            return;
        }
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($d, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($d);
    }

    /** Giai nen files/ vao thu muc tam (chong zip-slip) roi doi cho thu muc storage/files. */
    private static function restoreFiles(string $path): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException(t('bk.err.bad_zip'));
        }
        if (!self::unlockZip($zip)) {
            throw new \RuntimeException(t('bk.err.password'));
        }
        $m = self::readManifest($zip);
        if (!$m) {
            throw new \RuntimeException(t('bk.err.no_manifest'));
        }
        $stage = self::tmp() . '/restore_files_' . bin2hex(random_bytes(4));
        mkdir($stage, 0775, true);
        try {
            foreach ($m['files'] as $f) {
                $rel = (string) $f['path'];
                if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0") || $rel[0] === '/' || preg_match('#^[A-Za-z]:#', $rel) || str_contains($rel, '\\')) {
                    throw new \RuntimeException('Unsafe path in archive');
                }
                $dest = $stage . '/' . $rel;
                is_dir(dirname($dest)) || mkdir(dirname($dest), 0775, true);
                $s = $zip->getStream('files/' . $rel);
                if (!$s) {
                    throw new \RuntimeException(t('bk.err.entry_sha', ['f' => $rel]));
                }
                $o = fopen($dest, 'wb');
                stream_copy_to_stream($s, $o);
                fclose($o);
                fclose($s);
                if (!hash_equals((string) $f['sha256'], hash_file('sha256', $dest))) {
                    throw new \RuntimeException(t('bk.err.entry_sha', ['f' => $rel]));
                }
            }
            $zip->close();
            $live = BASE_PATH . '/storage/files';
            $old = self::tmp() . '/files_old_' . bin2hex(random_bytes(4));
            if (is_dir($live) && !@rename($live, $old)) {
                throw new \RuntimeException('Cannot replace storage/files (in use?)');
            }
            if (!@rename($stage, $live)) {
                is_dir($old) && @rename($old, $live);
                throw new \RuntimeException('Cannot move restored files');
            }
            self::rrmdir($old);
        } catch (\Throwable $e) {
            @$zip->close();
            self::rrmdir($stage);
            throw $e;
        }
    }

    /** Nap lai tu 1 tep zip (khong tao ban an toan). */
    private static function apply(string $path, string $scope): void
    {
        if ($scope !== 'files') {
            $dump = self::extractDump($path);
            try {
                self::runDump(self::pdo(), $dump);
            } finally {
                @unlink($dump);
            }
        }
        if ($scope !== 'db') {
            self::restoreFiles($path);
        }
    }

    /**
     * Phuc hoi: tao ban sao luu an toan truoc, bat che do bao tri, nap lai; loi thi tu dong quay ve ban an toan.
     * @return array{0:bool,1:string}
     */
    public static function restore(int $backupId, string $scope): array
    {
        $b = Repo::find('sys_backup_backups', $backupId);
        if (!$b || $b['status'] !== 'completed' || !$b['file_name'] || !is_file(self::path($b['file_name']))) {
            return [false, t('bk.err.missing_file')];
        }
        if (!in_array($scope, ['db', 'files', 'both'], true) || ($scope !== 'files' && $b['backup_type'] === 'files') || ($scope !== 'db' && $b['backup_type'] === 'db')) {
            return [false, t('bk.err.scope')];
        }
        @set_time_limit(0);
        @ignore_user_abort(true);
        [$ok, $msg] = self::checkArchive(self::path($b['file_name']), $b['sha256'], false);
        if (!$ok) {
            return [false, $msg];
        }
        [$sok, $smsg, $sid] = self::create($scope === 'both' ? 'full' : $scope, 'pre_restore', null, 'Auto: before restore #' . $backupId);
        if (!$sok) {
            return [false, t('bk.err.safety') . ': ' . $smsg];
        }
        if (!self::lock()) {
            return [false, t('bk.err.busy')];
        }
        $flag = self::tmp() . '/maintenance';
        file_put_contents($flag, (string) time());
        $rid = Repo::insert('sys_backup_restores', ['backup_id' => $backupId, 'scope' => $scope, 'status' => 'running', 'safety_backup_id' => $sid, 'started_at' => Repo::now()], true, false);
        $status = 'failed';
        $message = '';
        try {
            self::apply(self::path($b['file_name']), $scope);
            $status = 'completed';
            $message = 'OK';
        } catch (\Throwable $e) {
            $message = mb_substr($e->getMessage(), 0, 300);
            try {
                $sb = Repo::find('sys_backup_backups', $sid);
                self::apply(self::path($sb['file_name']), $scope);
                $status = 'rolled_back';
                $message .= ' | ' . t('bk.rolled_back');
            } catch (\Throwable $e2) {
                $message .= ' | ROLLBACK FAILED: ' . mb_substr($e2->getMessage(), 0, 150);
            }
        } finally {
            @unlink($flag);
            self::unlock();
        }
        Repo::exec('UPDATE sys_backup_restores SET status = ?, message = ?, finished_at = ? WHERE id = ?', [$status, mb_substr($message, 0, 480), Repo::now(), $rid]);
        return [$status === 'completed', $message];
    }

    // ------------------------------------------------------------------ xoa / giu so luong
    public static function purgeFile(array $b): void
    {
        if (!empty($b['file_name'])) {
            @unlink(self::path($b['file_name']));
            Repo::exec('UPDATE sys_backup_backups SET file_name = NULL, message = ? WHERE id = ?', ['File purged', $b['id']]);
        }
    }

    /** Giu N ban gan nhat cua lich (bo qua ban bi khoa): ban cu hon bi xoa mem va xoa tep. */
    public static function retention(int $scheduleId, int $keep): int
    {
        if ($keep <= 0) {
            return 0;
        }
        $rows = Repo::all("SELECT * FROM sys_backup_backups WHERE schedule_id = ? AND trigger_type = 'schedule' AND status = 'completed' AND is_locked = 0 AND deleted_at IS NULL ORDER BY id DESC", [$scheduleId]);
        $n = 0;
        foreach (array_slice($rows, $keep) as $b) {
            Repo::softDelete('sys_backup_backups', (int) $b['id']);
            self::purgeFile($b);
            $n++;
        }
        return $n;
    }

    // ------------------------------------------------------------------ lich
    public static function nextRun(array $s, ?int $from = null): string
    {
        $from ??= time();
        [$h, $mi] = array_map('intval', explode(':', ($s['run_time'] ?: '02:00') . ':0'));
        $at = fn(int $ts) => mktime($h, $mi, 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts));
        switch ($s['frequency']) {
            case 'interval':
                return date('Y-m-d H:i:s', $from + max(5, (int) $s['interval_minutes']) * 60);
            case 'weekly':
                $wd = max(1, min(7, (int) $s['weekday']));
                for ($i = 0; $i <= 7; $i++) {
                    $ts = $at(strtotime("+$i day", $from));
                    if ((int) date('N', $ts) === $wd && $ts > $from) {
                        return date('Y-m-d H:i:s', $ts);
                    }
                }
                break;
            case 'monthly':
                $md = max(1, min(31, (int) $s['month_day']));
                for ($i = 0; $i < 3; $i++) {
                    $base = strtotime(date('Y-m-01', $from) . " +$i month");
                    $day = min($md, (int) date('t', $base));
                    $ts = mktime($h, $mi, 0, (int) date('n', $base), $day, (int) date('Y', $base));
                    if ($ts > $from) {
                        return date('Y-m-d H:i:s', $ts);
                    }
                }
                break;
            default:
                $ts = $at($from);
                return date('Y-m-d H:i:s', $ts > $from ? $ts : $at(strtotime('+1 day', $from)));
        }
        return date('Y-m-d H:i:s', $from + 86400);
    }

    public static function superAdmins(): array
    {
        return array_map('intval', array_column(Repo::all("SELECT DISTINCT ur.user_id AS id FROM sys_acl_user_roles ur JOIN sys_acl_roles r ON r.id = ur.role_id AND r.code = 'SUPER_ADMIN' AND r.deleted_at IS NULL
            JOIN sys_user_users u ON u.id = ur.user_id AND u.status = 'active' AND u.deleted_at IS NULL WHERE ur.deleted_at IS NULL"), 'id'));
    }

    public static function notifyFailure(string $what, string $msg): void
    {
        try {
            Notify::event(self::superAdmins(), 'bk.n_failed', ['what' => $what, 'error' => mb_substr($msg, 0, 200)], ['category' => 'system', 'level' => 'danger', 'link' => 'sys_backup/backups']);
        } catch (\Throwable $e) {
        }
    }

    /** Chay cac lich den han (goi tu bin/cron.php). @return string[] nhat ky */
    public static function runDue(): array
    {
        $log = [];
        $due = Repo::all("SELECT * FROM sys_backup_schedules WHERE enabled = 1 AND deleted_at IS NULL AND next_run_at IS NOT NULL AND next_run_at <= ? ORDER BY next_run_at", [Repo::now()]);
        foreach ($due as $s) {
            $db = Repo::db();
            $db->execute('UPDATE sys_backup_schedules SET next_run_at = ? WHERE id = ? AND next_run_at = ?', [self::nextRun($s), $s['id'], $s['next_run_at']]);
            if ((int) $db->affectedRows() !== 1) {
                continue; // tien trinh khac da nhan
            }
            [$ok, $msg, $bid] = self::create($s['backup_type'], 'schedule', (int) $s['id'], $s['name']);
            if ($ok && (int) $s['verify_after']) {
                [$ok, $vmsg] = self::verify($bid, false);
                if (!$ok) {
                    $msg = 'Verify failed: ' . $vmsg;
                }
            }
            if ($ok) {
                self::retention((int) $s['id'], (int) $s['keep_last']);
            } else {
                self::notifyFailure($s['name'], $msg);
            }
            Repo::exec('UPDATE sys_backup_schedules SET last_run_at = ?, last_status = ?, last_message = ? WHERE id = ?', [Repo::now(), $ok ? 'completed' : 'failed', mb_substr($ok ? (string) $msg : $msg, 0, 290), $s['id']]);
            $log[] = "#{$s['id']} {$s['name']}: " . ($ok ? 'OK' : 'FAILED ' . $msg);
        }
        return $log;
    }

    // ------------------------------------------------------------------ tai len ban sao luu ben ngoai
    /** @return array{0:bool,1:string,2:int} */
    public static function register(string $tmpFile, ?string $note, string $password = ''): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::RDONLY) !== true) {
            return [false, t('bk.err.bad_zip'), 0];
        }
        if (!self::unlockZip($zip, $password)) {
            $zip->close();
            return [false, t('bk.err.password'), 0];
        }
        $m = self::readManifest($zip);
        $zip->close();
        if (!$m) {
            return [false, t('bk.err.no_manifest'), 0];
        }
        [$ok, $msg] = self::checkArchive($tmpFile);
        if (!$ok) {
            return [false, $msg, 0];
        }
        $name = sprintf('backup_%s_%s_%s.zip', $m['type'], date('Ymd_His'), bin2hex(random_bytes(3)));
        if (!@copy($tmpFile, self::path($name))) {
            return [false, t('bk.err.disk'), 0];
        }
        $id = Repo::insert('sys_backup_backups', ['backup_type' => $m['type'], 'trigger_type' => 'uploaded', 'status' => 'completed', 'file_name' => $name, 'size_bytes' => filesize(self::path($name)),
            'sha256' => hash_file('sha256', self::path($name)), 'table_count' => $m['db'] ? count($m['db']['tables']) : null, 'row_count' => $m['db']['rows'] ?? null,
            'file_count' => $m['type'] === 'db' ? null : count($m['files']), 'note' => $note ? mb_substr($note, 0, 300) : null, 'verify_status' => 'ok', 'verify_message' => mb_substr($msg, 0, 480),
            'verified_at' => Repo::now(), 'started_at' => Repo::now(), 'finished_at' => Repo::now()], true, false);
        return [true, $name, $id];
    }
}
