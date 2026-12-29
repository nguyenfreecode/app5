<?php
declare(strict_types=1);

namespace App\Core\Cache;

use App\Core\Repo;

/**
 * Bo nho dem tap trung (sys_cache). Luu tren tep (storage/cache/data/<ns>/xx/<sha1>.cache), khong can dich vu ngoai.
 * Chinh sach (TTL, bat/tat, gioi han) doc tu tep policy.json - khong truy van CSDL tren duong xu ly yeu cau.
 * Thong ke cong don trong tep va chi ghi vao CSDL khi cron (hoac khi xem trang thong ke).
 *   Cache::remember('ns', 'khoa', fn() => ..., ttl?)   Cache::forget('ns','khoa')   Cache::flush('ns')
 * Bang thay doi (Repo::exec) tu dong lam moi cac ns khai bao 'tables' trong app/config/cache.php.
 */
final class Cache
{
    private static ?array $policy = null;
    private static ?array $registry = null;
    private static ?array $tableMap = null;
    private static array $cnt = [];
    private static bool $hooked = false;
    private static bool $busy = false;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/cache/data';
    }

    public static function registry(): array
    {
        return self::$registry ??= (array) (require APP_PATH . '/config/cache.php');
    }

    public static function validNs(string $ns): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9_.-]{1,39}$/', $ns);
    }

    /* ---------------- chinh sach ---------------- */

    private static function policy(): array
    {
        if (self::$policy !== null) {
            return self::$policy;
        }
        $f = self::dir() . '/_policy.json';
        $p = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        if (!is_array($p)) {
            $p = self::rebuildPolicy();
        }
        return self::$policy = $p;
    }

    public static function setting(string $key, string $default = ''): string
    {
        try {
            $v = Repo::val('SELECT setting_value FROM sys_cache_settings WHERE setting_key = ?', [$key]);
            return $v === null ? $default : (string) $v;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function saveSetting(string $key, string $val): void
    {
        Repo::exec('INSERT INTO sys_cache_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $val]);
    }

    /** Doc cau hinh tu CSDL va ghi lai tep policy.json (goi sau moi lan sua cau hinh). */
    public static function rebuildPolicy(): array
    {
        $p = ['enabled' => 1, 'default_ttl' => 300, 'max_mb' => 200, 'stats' => 1, 'ns' => []];
        try {
            $p['enabled'] = (int) self::setting('enabled', '1');
            $p['default_ttl'] = max(0, (int) self::setting('default_ttl', '300'));
            $p['max_mb'] = max(0, (int) self::setting('max_mb', '200'));
            $p['stats'] = (int) self::setting('stats_enabled', '1');
            foreach (Repo::all('SELECT code, ttl_seconds, enabled, max_entries FROM sys_cache_namespaces WHERE deleted_at IS NULL') as $r) {
                $p['ns'][$r['code']] = ['ttl' => (int) $r['ttl_seconds'], 'on' => (int) $r['enabled'], 'max' => (int) $r['max_entries']];
            }
        } catch (\Throwable $e) {
            return $p; // chua co bang: chay voi mac dinh, khong ghi tep
        }
        @mkdir(self::dir(), 0775, true);
        @file_put_contents(self::dir() . '/_policy.json', json_encode($p), LOCK_EX);
        return self::$policy = $p;
    }

    private static function nsPolicy(string $ns): ?array
    {
        $p = self::policy();
        if (!$p['enabled']) {
            return null;
        }
        $n = $p['ns'][$ns] ?? ['ttl' => $p['default_ttl'], 'on' => 1, 'max' => 0];
        return $n['on'] ? $n : null;
    }

    public static function enabled(): bool
    {
        return (bool) self::policy()['enabled'];
    }

    /* ---------------- doc / ghi ---------------- */

    private static function file(string $ns, string $key): string
    {
        $h = sha1($key);
        return self::dir() . '/' . $ns . '/' . substr($h, 0, 2) . '/' . $h . '.cache';
    }

    private static function count(string $ns, string $what, int $n = 1): void
    {
        self::$cnt[$ns][$what] = (self::$cnt[$ns][$what] ?? 0) + $n;
        if (!self::$hooked) {
            self::$hooked = true;
            register_shutdown_function([self::class, 'persistCounters']);
        }
    }

    /** @param bool $hit  tra ve true neu trung cache */
    public static function get(string $ns, string $key, &$hit = null)
    {
        $hit = false;
        if (!self::validNs($ns) || !self::nsPolicy($ns)) {
            return null;
        }
        $fp = @fopen(self::file($ns, $key), 'rb');
        if (!$fp) {
            self::count($ns, 'm');
            return null;
        }
        $h = json_decode((string) fgets($fp), true);
        if (!is_array($h) || ((int) ($h['e'] ?? 0) > 0 && (int) $h['e'] < time())) {
            fclose($fp);
            @unlink(self::file($ns, $key));
            self::count($ns, 'm');
            return null;
        }
        $raw = (string) stream_get_contents($fp);
        fclose($fp);
        $v = @unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($v) || !array_key_exists(0, $v)) {
            self::count($ns, 'm');
            return null;
        }
        $hit = true;
        self::count($ns, 'h');
        self::count($ns, 's', (int) ($h['c'] ?? 0));
        return $v[0];
    }

    /** @param ?int $ttl giay; null = theo chinh sach cua ns; 0 = khong het han */
    public static function set(string $ns, string $key, $value, ?int $ttl = null, int $computeMs = 0): bool
    {
        if (!self::validNs($ns) || !($np = self::nsPolicy($ns))) {
            return false;
        }
        $ttl ??= (int) $np['ttl'];
        $f = self::file($ns, $key);
        $dir = dirname($f);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        $hdr = json_encode(['k' => mb_substr($key, 0, 160), 'e' => $ttl > 0 ? time() + $ttl : 0, 'c' => $computeMs, 'cr' => time()]);
        $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $hdr . "\n" . serialize([$value])) === false) {
            return false;
        }
        @rename($tmp, $f);
        self::count($ns, 'w');
        return true;
    }

    public static function remember(string $ns, string $key, callable $fn, ?int $ttl = null)
    {
        $v = self::get($ns, $key, $hit);
        if ($hit) {
            return $v;
        }
        $t = microtime(true);
        $v = $fn();
        self::set($ns, $key, $v, $ttl, (int) round((microtime(true) - $t) * 1000));
        return $v;
    }

    public static function forget(string $ns, string $key): void
    {
        if (self::validNs($ns) && @unlink(self::file($ns, $key))) {
            self::count($ns, 'f');
        }
    }

    /** Xoa 1 muc theo ten tep (trang quan ly). */
    public static function forgetHash(string $ns, string $hash): bool
    {
        if (!self::validNs($ns) || !preg_match('/^[a-f0-9]{40}$/', $hash)) {
            return false;
        }
        return @unlink(self::dir() . '/' . $ns . '/' . substr($hash, 0, 2) . '/' . $hash . '.cache');
    }

    /* ---------------- xoa / lam moi ---------------- */

    private static function rrm(string $dir): array
    {
        $n = 0;
        $b = 0;
        if (!is_dir($dir)) {
            return [0, 0];
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            if ($f->isDir()) {
                @rmdir($f->getPathname());
            } else {
                if (str_ends_with($f->getFilename(), '.cache')) {
                    $n++;
                    $b += $f->getSize();
                }
                @unlink($f->getPathname());
            }
        }
        @rmdir($dir);
        return [$n, $b];
    }

    /** Xoa toan bo 1 ns. @return array{0:int,1:int} [so muc, byte] */
    public static function flush(string $ns, string $trigger = 'system', ?int $uid = null, bool $log = true): array
    {
        if (!self::validNs($ns)) {
            return [0, 0];
        }
        $reg = self::registry()[$ns] ?? null;
        if ($reg && ($reg['driver'] ?? '') === 'lang') {
            $files = glob(BASE_PATH . '/storage/cache/lang_*.php') ?: [];
            $b = 0;
            foreach ($files as $f) {
                $b += (int) @filesize($f);
            }
            \App\Core\Lang::flush();
            $r = [count($files), $b];
        } else {
            $r = self::rrm(self::dir() . '/' . $ns);
        }
        if ($log && ($r[0] > 0 || $trigger === 'manual')) {
            self::log('flush', $ns, $r[0], $r[1], $trigger, $uid);
        }
        if ($trigger !== 'table') {
            try {
                Repo::exec('UPDATE sys_cache_namespaces SET last_flushed_at = ? WHERE code = ?', [date('Y-m-d H:i:s'), $ns]);
            } catch (\Throwable $e) {
            }
        }
        return $r;
    }

    public static function flushAll(string $trigger = 'system', ?int $uid = null): array
    {
        $n = 0;
        $b = 0;
        foreach (self::namespacesOnDisk() as $ns) {
            [$x, $y] = self::flush($ns, $trigger, $uid, false);
            $n += $x;
            $b += $y;
        }
        self::log('flush', '*', $n, $b, $trigger, $uid);
        return [$n, $b];
    }

    /** Hook tu Repo::exec: bang vua bi ghi -> xoa cac ns phu thuoc. */
    public static function tableChanged(string $table): void
    {
        if (self::$busy) {
            return;
        }
        if (self::$tableMap === null) {
            self::$tableMap = [];
            foreach (self::registry() as $ns => $c) {
                foreach ((array) ($c['tables'] ?? []) as $t) {
                    self::$tableMap[$t][] = $ns;
                }
            }
        }
        foreach (self::$tableMap[$table] ?? [] as $ns) {
            self::$busy = true;
            try {
                self::flush($ns, 'table', null, false);
            } finally {
                self::$busy = false;
            }
        }
    }

    public static function log(string $action, ?string $ns, int $entries, int $bytes, string $trigger, ?int $uid, ?string $detail = null): void
    {
        try {
            self::$busy = true;
            Repo::exec('INSERT INTO sys_cache_logs (action, ns, entries, bytes, trigger_type, user_id, detail, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$action, $ns, $entries, $bytes, $trigger, $uid, $detail ? mb_substr($detail, 0, 300) : null, date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
        } finally {
            self::$busy = false;
        }
    }

    /* ---------------- quet / thong ke dung luong ---------------- */

    /** @return string[] */
    public static function namespacesOnDisk(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
            $out[] = basename($d);
        }
        return $out;
    }

    /** @return array<string,array{entries:int,bytes:int,expired:int,oldest:?int}> */
    public static function scan(bool $withExpired = true, int $cap = 100000): array
    {
        $res = [];
        $seen = 0;
        $now = time();
        foreach (self::namespacesOnDisk() as $ns) {
            $r = ['entries' => 0, 'bytes' => 0, 'expired' => 0, 'oldest' => null];
            foreach (glob(self::dir() . '/' . $ns . '/*/*.cache') ?: [] as $f) {
                if (++$seen > $cap) {
                    break 2;
                }
                $r['entries']++;
                $r['bytes'] += (int) @filesize($f);
                $m = (int) @filemtime($f);
                $r['oldest'] = $r['oldest'] === null ? $m : min($r['oldest'], $m);
                if ($withExpired && ($fp = @fopen($f, 'rb'))) {
                    $h = json_decode((string) fgets($fp), true);
                    fclose($fp);
                    if (is_array($h) && (int) ($h['e'] ?? 0) > 0 && (int) $h['e'] < $now) {
                        $r['expired']++;
                    }
                }
            }
            $res[$ns] = $r;
        }
        foreach (self::registry() as $ns => $c) {
            if (($c['driver'] ?? '') === 'lang') {
                $files = glob(BASE_PATH . '/storage/cache/lang_*.php') ?: [];
                $res[$ns] = ['entries' => count($files), 'bytes' => array_sum(array_map(fn($f) => (int) @filesize($f), $files)), 'expired' => 0, 'oldest' => null];
            }
        }
        return $res;
    }

    /** Danh sach muc cua 1 ns (toi da $cap muc, moi nhat truoc). */
    public static function entries(string $ns, int $cap = 3000): array
    {
        $out = [];
        if (!self::validNs($ns)) {
            return $out;
        }
        $now = time();
        foreach (array_slice(glob(self::dir() . '/' . $ns . '/*/*.cache') ?: [], 0, $cap) as $f) {
            $fp = @fopen($f, 'rb');
            if (!$fp) {
                continue;
            }
            $h = json_decode((string) fgets($fp), true) ?: [];
            fclose($fp);
            $e = (int) ($h['e'] ?? 0);
            $out[] = ['hash' => basename($f, '.cache'), 'key' => (string) ($h['k'] ?? ''), 'bytes' => (int) @filesize($f), 'created' => (int) ($h['cr'] ?? @filemtime($f)),
                'expires' => $e, 'expired' => $e > 0 && $e < $now, 'compute_ms' => (int) ($h['c'] ?? 0)];
        }
        usort($out, fn($a, $b) => $b['created'] <=> $a['created']);
        return $out;
    }

    /** Don het han + giu gioi han so muc/dung luong. @return array{expired:int,evicted:int,bytes:int} */
    public static function sweep(string $trigger = 'system', ?int $uid = null): array
    {
        $now = time();
        $expired = 0;
        $evicted = 0;
        $bytes = 0;
        $pol = self::policy();
        $all = [];
        foreach (self::namespacesOnDisk() as $ns) {
            $list = [];
            foreach (glob(self::dir() . '/' . $ns . '/*/*.cache') ?: [] as $f) {
                $fp = @fopen($f, 'rb');
                if (!$fp) {
                    continue;
                }
                $h = json_decode((string) fgets($fp), true);
                fclose($fp);
                $sz = (int) @filesize($f);
                if (!is_array($h) || ((int) ($h['e'] ?? 0) > 0 && (int) $h['e'] < $now)) {
                    if (@unlink($f)) {
                        $expired++;
                        $bytes += $sz;
                    }
                    continue;
                }
                $list[] = [$f, (int) ($h['cr'] ?? 0), $sz];
            }
            usort($list, fn($a, $b) => $a[1] <=> $b[1]);
            $max = (int) ($pol['ns'][$ns]['max'] ?? 0);
            while ($max > 0 && count($list) > $max) {
                [$f, , $sz] = array_shift($list);
                if (@unlink($f)) {
                    $evicted++;
                    $bytes += $sz;
                }
            }
            foreach ($list as $x) {
                $all[] = $x;
            }
            // thu muc rong
            foreach (glob(self::dir() . '/' . $ns . '/*', GLOB_ONLYDIR) ?: [] as $d) {
                @rmdir($d);
            }
        }
        $limit = (int) $pol['max_mb'] * 1048576;
        if ($limit > 0) {
            $total = array_sum(array_column($all, 2));
            if ($total > $limit) {
                usort($all, fn($a, $b) => $a[1] <=> $b[1]);
                foreach ($all as [$f, , $sz]) {
                    if ($total <= $limit * 0.9) {
                        break;
                    }
                    if (@unlink($f)) {
                        $evicted++;
                        $bytes += $sz;
                        $total -= $sz;
                    }
                }
            }
        }
        if ($expired + $evicted > 0 || $trigger === 'manual') {
            self::log('sweep', '*', $expired + $evicted, $bytes, $trigger, $uid, "expired=$expired evicted=$evicted");
        }
        return ['expired' => $expired, 'evicted' => $evicted, 'bytes' => $bytes];
    }

    /** Nap truoc (warm) cho ns co khai bao 'warm'. @return int so ns da lam */
    public static function warm(string $ns, string $trigger = 'system', ?int $uid = null): bool
    {
        $c = self::registry()[$ns]['warm'] ?? null;
        if (!is_callable($c)) {
            return false;
        }
        $t = microtime(true);
        self::flush($ns, 'table', null, false);
        try {
            $c();
        } catch (\Throwable $e) {
        }
        self::log('warm', $ns, 0, 0, $trigger, $uid, (int) round((microtime(true) - $t) * 1000) . ' ms');
        return true;
    }

    /* ---------------- thong ke ---------------- */

    public static function persistCounters(): void
    {
        if (!self::$cnt || !self::policy()['stats']) {
            return;
        }
        $f = self::dir() . '/_stats.json';
        @mkdir(self::dir(), 0775, true);
        $fp = @fopen($f, 'c+');
        if (!$fp) {
            return;
        }
        if (flock($fp, LOCK_EX)) {
            $cur = json_decode((string) stream_get_contents($fp), true);
            $cur = is_array($cur) ? $cur : [];
            $b = date('Y-m-d H:00:00');
            foreach (self::$cnt as $ns => $c) {
                $r = &$cur[$b][$ns];
                $r ??= ['h' => 0, 'm' => 0, 'w' => 0, 'f' => 0, 's' => 0];
                foreach (['h', 'm', 'w', 'f', 's'] as $k) {
                    $r[$k] += (int) ($c[$k] ?? 0);
                }
                unset($r);
            }
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($cur));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
        self::$cnt = [];
    }

    /** Dua bo dem trong tep vao CSDL (cron / khi xem thong ke). */
    public static function flushStats(): void
    {
        $f = self::dir() . '/_stats.json';
        if (!is_file($f)) {
            return;
        }
        $fp = @fopen($f, 'c+');
        if (!$fp || !flock($fp, LOCK_EX)) {
            return;
        }
        $cur = json_decode((string) stream_get_contents($fp), true);
        if (is_array($cur) && $cur) {
            try {
                foreach ($cur as $bucket => $nss) {
                    foreach ($nss as $ns => $c) {
                        Repo::exec('INSERT INTO sys_cache_stats (bucket, ns, hits, misses, writes, forgets, saved_ms) VALUES (?,?,?,?,?,?,?)
                            ON DUPLICATE KEY UPDATE hits = hits + VALUES(hits), misses = misses + VALUES(misses), writes = writes + VALUES(writes), forgets = forgets + VALUES(forgets), saved_ms = saved_ms + VALUES(saved_ms)',
                            [$bucket, $ns, $c['h'], $c['m'], $c['w'], $c['f'], $c['s']]);
                    }
                }
                ftruncate($fp, 0);
            } catch (\Throwable $e) {
            }
        }
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    /** Dong bo ns khai bao trong config vao CSDL (lan dau). */
    public static function ensureNamespaces(): void
    {
        try {
            foreach (self::registry() as $code => $c) {
                if (!Repo::val('SELECT COUNT(*) FROM sys_cache_namespaces WHERE code = ?', [$code])) {
                    Repo::exec('INSERT INTO sys_cache_namespaces (code, builtin, ttl_seconds, enabled, created_at) VALUES (?,1,?,1,?)', [$code, (int) ($c['ttl'] ?? 300), date('Y-m-d H:i:s')]);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /** Tuan tu cron: thong ke, quy tac tu dong, don dep. */
    public static function tick(): string
    {
        self::flushStats();
        $out = [];
        $due = Repo::all('SELECT * FROM sys_cache_rules WHERE enabled = 1 AND deleted_at IS NULL AND (last_run_at IS NULL OR last_run_at <= DATE_SUB(NOW(), INTERVAL every_minutes MINUTE))');
        foreach ($due as $r) {
            $res = self::runRule($r, 'auto');
            $out[] = $r['id'] . ':' . $res;
        }
        $m = (int) date('i');
        if ($m === 11) {
            $keep = max(1, (int) self::setting('stats_days', '30'));
            Repo::exec('DELETE FROM sys_cache_stats WHERE bucket < DATE_SUB(NOW(), INTERVAL ? DAY)', [$keep]);
            Repo::exec('DELETE FROM sys_cache_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [max(1, (int) self::setting('log_days', '90'))]);
        }
        return $out ? implode(' ', $out) : 'idle';
    }

    public static function runRule(array $r, string $trigger = 'manual', ?int $uid = null): string
    {
        $ns = (string) $r['namespace_code'];
        $res = 'ok';
        try {
            if ($r['action'] === 'sweep') {
                $x = self::sweep($trigger, $uid);
                $res = ($x['expired'] + $x['evicted']) . ' entries';
            } elseif ($r['action'] === 'clear') {
                [$n] = $ns === '*' ? self::flushAll($trigger, $uid) : self::flush($ns, $trigger, $uid);
                $res = $n . ' entries';
            } else {
                $names = $ns === '*' ? array_keys(array_filter(self::registry(), fn($c) => isset($c['warm']))) : [$ns];
                $k = 0;
                foreach ($names as $n) {
                    $k += self::warm($n, $trigger, $uid) ? 1 : 0;
                }
                $res = $k . ' ns';
            }
        } catch (\Throwable $e) {
            $res = 'error: ' . mb_substr($e->getMessage(), 0, 120);
        }
        Repo::exec('UPDATE sys_cache_rules SET last_run_at = ?, last_result = ? WHERE id = ?', [date('Y-m-d H:i:s'), $res, $r['id']]);
        return $res;
    }
}
