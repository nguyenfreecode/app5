<?php
declare(strict_types=1);

namespace App\Core\Search;

use App\Core\Repo;

/**
 * Tim kiem tap trung (com_search). Chi muc FULLTEXT (com_search_index) chi dung de THU HEP ung vien;
 * moi ket qua luon JOIN lai bang goc va ap dung dung quy tac xem cua module do (visible), nen khong bao gio vuot quyen
 * va khong hien ban ghi da xoa du chi muc chua kip cap nhat.
 */
final class Search
{
    private const BATCH = 500;
    private const PART_CAP = 20000;
    private static ?array $cfg = null;
    private static array $set = [];

    public static function config(): array
    {
        return self::$cfg ??= (require APP_PATH . '/config/search.php');
    }

    public static function setting(string $k, string $d = ''): string
    {
        if (!array_key_exists($k, self::$set)) {
            $v = Repo::val('SELECT setting_value FROM com_search_settings WHERE setting_key = ?', [$k]);
            self::$set[$k] = $v === null || $v === false ? null : (string) $v;
        }
        return self::$set[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO com_search_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$set[$k] = $v;
    }

    public static function ensureSources(): void
    {
        foreach (array_keys(self::config()) as $e) {
            Repo::exec('INSERT IGNORE INTO com_search_sources (entity, enabled) VALUES (?, 1)', [$e]);
        }
    }

    // ------------------------------------------------------------------ van ban
    private const FROM = 'àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ';
    private const TO   = 'aaaaaaaaaaaaaaaaaeeeeeeeeeeeiiiiiooooooooooooooooouuuuuuuuuuuyyyyyd';

    /** Chu thuong + bo dau tieng Viet, do dai ky tu khong doi (de giu vi tri khi to sang). */
    public static function fold(string $s): string
    {
        static $map = null;
        if ($map === null) {
            $map = array_combine(mb_str_split(self::FROM), mb_str_split(self::TO));
        }
        return strtr(mb_strtolower($s), $map);
    }

    /** @return string[] */
    public static function tokens(string $q): array
    {
        return array_values(array_filter(preg_split('/[^\p{L}\p{N}_]+/u', $q) ?: [], fn($t) => $t !== ''));
    }

    /** Doan trich quanh vi tri khop dau tien (da escape HTML), to <mark> cac tu khoa. */
    public static function snippet(string $text, array $tokens, int $len = 220, bool $trim = true): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        $f = self::fold($text);
        $ft = array_values(array_unique(array_map([self::class, 'fold'], array_filter($tokens, fn($t) => mb_strlen($t) >= 2))));
        $start = 0;
        $first = null;
        foreach ($ft as $t) {
            $p = $t === '' ? false : mb_strpos($f, $t);
            if ($p !== false && ($first === null || $p < $first)) {
                $first = $p;
            }
        }
        if ($trim && $first !== null) {
            $start = max(0, $first - 60);
        }
        $seg = $trim ? mb_substr($text, $start, $len) : $text;
        $fs = self::fold($seg);
        $ranges = [];
        foreach ($ft as $t) {
            if ($t === '') {
                continue;
            }
            for ($o = 0; ($p = mb_strpos($fs, $t, $o)) !== false; $o = $p + mb_strlen($t)) {
                $ranges[] = [$p, $p + mb_strlen($t)];
            }
        }
        usort($ranges, fn($a, $b) => $a[0] <=> $b[0]);
        $out = '';
        $pos = 0;
        foreach ($ranges as [$a, $b]) {
            if ($a < $pos) {
                $a = $pos;
            }
            if ($b <= $a) {
                continue;
            }
            $out .= htmlspecialchars(mb_substr($seg, $pos, $a - $pos), ENT_QUOTES) . '<mark>' . htmlspecialchars(mb_substr($seg, $a, $b - $a), ENT_QUOTES) . '</mark>';
            $pos = $b;
        }
        $out .= htmlspecialchars(mb_substr($seg, $pos), ENT_QUOTES);
        return ($trim && $start > 0 ? '… ' : '') . $out . ($trim && mb_strlen($text) > $start + $len ? ' …' : '');
    }

    // ------------------------------------------------------------------ lap chi muc
    private static function table(array $c): string
    {
        return preg_split('/\s+/', trim($c['index']['from']))[0];
    }

    private static function upsert(string $entity, array $rows): void
    {
        if (!$rows) {
            return;
        }
        $vals = [];
        $bind = [];
        $now = Repo::now();
        foreach ($rows as $r) {
            $vals[] = '(?,?,?,?,?,?,?,?,?,?,?)';
            $code = mb_substr((string) ($r['code'] ?? ''), 0, 120);
            $title = mb_substr((string) $r['title'], 0, 300);
            $body = mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) ($r['body'] ?? '')))), 0, 60000);
            array_push($bind, $entity, (int) $r['id'], $code ?: null, $title, $body ?: null, self::fold($code) ?: null, self::fold($title), $body !== '' ? self::fold($body) : null,
                $r['node_id'] !== null ? (int) $r['node_id'] : null, $r['upd'], $now);
        }
        Repo::exec('INSERT INTO com_search_index (entity, ref_id, code, title, body, code_f, title_f, body_f, node_id, src_updated_at, indexed_at) VALUES ' . implode(',', $vals)
            . ' ON DUPLICATE KEY UPDATE code = VALUES(code), title = VALUES(title), body = VALUES(body), code_f = VALUES(code_f), title_f = VALUES(title_f), body_f = VALUES(body_f), node_id = VALUES(node_id), src_updated_at = VALUES(src_updated_at), indexed_at = VALUES(indexed_at)', $bind);
    }

    /** Lap chi muc 1 nguon. $full=true: quet lai tat ca + don ban ghi mo coi. @return array{rows:int,ms:int} */
    public static function reindex(string $entity, bool $full = false): array
    {
        $cfg = self::config()[$entity] ?? null;
        if (!$cfg) {
            return ['rows' => 0, 'ms' => 0];
        }
        @set_time_limit(0);
        self::ensureSources();
        $t0 = microtime(true);
        $src = Repo::one('SELECT * FROM com_search_sources WHERE entity = ?', [$entity]);
        $since = !$full && $src['last_indexed_at'] ? date('Y-m-d H:i:s', strtotime((string) $src['last_indexed_at']) - 15) : null;
        $started = Repo::now();
        $ix = $cfg['index'];
        $last = 0;
        $n = 0;
        try {
            while (true) {
                $sql = "SELECT {$ix['select']}, {$ix['upd']} AS upd FROM {$ix['from']} WHERE ({$ix['where']}) AND t.id > ?" . ($since ? " AND {$ix['upd']} >= ?" : '') . ' ORDER BY t.id LIMIT ' . self::BATCH;
                $rows = Repo::all($sql, $since ? [$last, $since] : [$last]);
                if (!$rows) {
                    break;
                }
                self::upsert($entity, $rows);
                $n += count($rows);
                $last = (int) end($rows)['id'];
                if (count($rows) < self::BATCH) {
                    break;
                }
            }
            if ($full) {
                self::cleanup($entity, $cfg);
            }
            $cnt = (int) Repo::val('SELECT COUNT(*) FROM com_search_index WHERE entity = ?', [$entity]);
            $ms = (int) round((microtime(true) - $t0) * 1000);
            Repo::exec('UPDATE com_search_sources SET last_indexed_at = ?, last_full_at = IF(?, ?, last_full_at), doc_count = ?, last_ms = ?, last_error = NULL WHERE entity = ?', [$started, $full ? 1 : 0, $started, $cnt, $ms, $entity]);
            return ['rows' => $n, 'ms' => $ms];
        } catch (\Throwable $e) {
            Repo::exec('UPDATE com_search_sources SET last_error = ? WHERE entity = ?', [mb_substr($e->getMessage(), 0, 290), $entity]);
            return ['rows' => $n, 'ms' => 0, 'error' => $e->getMessage()];
        }
    }

    private static function cleanup(string $entity, array $cfg): void
    {
        $ix = $cfg['index'];
        Repo::exec("DELETE i FROM com_search_index i WHERE i.entity = ? AND NOT EXISTS (SELECT 1 FROM {$ix['from']} WHERE t.id = i.ref_id AND ({$ix['where']}))", [$entity]);
    }

    /** Dong bo them (cron moi phut) cac nguon dang bat; moi gio don dep. */
    public static function sync(): array
    {
        self::ensureSources();
        $out = [];
        foreach (Repo::all('SELECT entity FROM com_search_sources WHERE enabled = 1') as $s) {
            if (isset(self::config()[$s['entity']])) {
                $r = self::reindex($s['entity'], false);
                if ($r['rows']) {
                    $out[] = $s['entity'] . '=' . $r['rows'];
                }
                if (date('i') === '37') {
                    self::cleanup($s['entity'], self::config()[$s['entity']]);
                }
            }
        }
        if (date('i') === '41') {
            Repo::exec('DELETE FROM com_search_logs WHERE created_at < ?', [date('Y-m-d H:i:s', time() - max(1, (int) self::setting('log_days', '90')) * 86400)]);
        }
        return $out;
    }

    /** Module nghiep vu goi khi du lieu doi de chi muc cap nhat ngay (khong can cho cron). */
    public static function touch(string $entity, int $id): void
    {
        $cfg = self::config()[$entity] ?? null;
        if (!$cfg) {
            return;
        }
        $ix = $cfg['index'];
        $rows = Repo::all("SELECT {$ix['select']}, {$ix['upd']} AS upd FROM {$ix['from']} WHERE ({$ix['where']}) AND t.id = ?", [$id]);
        $rows ? self::upsert($entity, $rows) : Repo::exec('DELETE FROM com_search_index WHERE entity = ? AND ref_id = ?', [$entity, $id]);
    }

    /** Nguon chua tung lap chi muc: tu lap neu nho (<=20000 dong), ngc lai tra ve danh sach de bao quan tri. @return string[] */
    public static function ensureIndexed(): array
    {
        self::ensureSources();
        $big = [];
        foreach (Repo::all('SELECT entity FROM com_search_sources WHERE enabled = 1 AND last_indexed_at IS NULL') as $s) {
            $cfg = self::config()[$s['entity']] ?? null;
            if (!$cfg) {
                continue;
            }
            $ix = $cfg['index'];
            $n = (int) Repo::val("SELECT COUNT(*) FROM {$ix['from']} WHERE ({$ix['where']})");
            $n <= 20000 ? self::reindex($s['entity'], true) : $big[] = $s['entity'];
        }
        return $big;
    }

    // ------------------------------------------------------------------ tim kiem
    /** Nguon nguoi dung duoc phep tim (bat + co quyen). @return array<string,array> */
    public static function allowed(): array
    {
        self::ensureSources();
        $on = array_column(Repo::all('SELECT entity FROM com_search_sources WHERE enabled = 1'), 'entity');
        $acl = di('acl');
        $out = [];
        foreach (self::config() as $e => $c) {
            if (in_array($e, $on, true) && ($c['perm'] === '' || $acl->can($c['perm']))) {
                $out[$e] = $c;
            }
        }
        return $out;
    }

    /** @return array{0:string,1:array,2:string,3:array,4:array} cond, bind, score, scoreBind, tokens */
    private static function condition(string $q, string $mode): array
    {
        $q = trim($q);
        $tok = self::tokens($q);
        if ($q === '') {
            return ['1=1', [], '0', [], []];
        }
        $q = self::fold($q);   // chi muc luu ban da bo dau (ke ca d/đ) nen so khop khong phan biet dau
        $match = 'MATCH(i.code_f, i.title_f, i.body_f) AGAINST (? IN BOOLEAN MODE)';
        if ($mode === 'exact') {
            return ['(i.code_f = ? OR i.title_f = ?)', [$q, $q], '10', [], $tok];
        }
        if ($mode === 'contains') {
            $l = '%' . Repo::likeEscape($q) . '%';
            return ['(i.code_f LIKE ? OR i.title_f LIKE ? OR i.body_f LIKE ?)', [$l, $l, $l], 'IF(i.title_f LIKE ?, 2, 1)', [$l], $tok];
        }
        if ($mode === 'boolean') {
            $b = trim((string) preg_replace('/[@()~<>\\\\]+/', ' ', $q));
            if (substr_count($b, '"') % 2) {
                $b = str_replace('"', '', $b);
            }
            return ["($match OR i.code_f LIKE ?)", [$b, Repo::likeEscape($q) . '%'], "$match + IF(i.code_f = ?, 20, 0)", [$b, $q], $tok];
        }
        $ft = [];
        $short = [];
        foreach (self::tokens($q) as $t) {
            mb_strlen($t) >= 3 ? $ft[] = '+' . $t . '*' : $short[] = $t;
        }
        $shortSql = '';
        $shortBind = [];
        foreach ($short as $t) {
            $l = '%' . Repo::likeEscape($t) . '%';
            $shortSql .= ' AND (i.title_f LIKE ? OR i.code_f LIKE ?)';
            array_push($shortBind, $l, $l);
        }
        $codeLike = Repo::likeEscape($q) . '%';
        if ($ft) {
            $f = implode(' ', $ft);
            return ["(($match$shortSql) OR i.code_f LIKE ?)", array_merge([$f], $shortBind, [$codeLike]), "$match + IF(i.code_f = ?, 20, 0)", [$f, $q], $tok];
        }
        return ['((1=1' . $shortSql . ') OR i.code_f LIKE ?)', array_merge($shortBind, [$codeLike]), 'IF(i.code_f = ?, 20, 1)', [$q], $tok];
    }

    /**
     * @param array{q?:string,mode?:string,entities?:string[],node?:int,from?:string,to?:string,sort?:string,page?:int,size?:int} $p
     * @return array{rows:array,total:int,facets:array<string,int>,pages:int,page:int,tokens:array,ms:int,capped:bool,error:?string}
     */
    public static function search(array $p, int $uid): array
    {
        $t0 = microtime(true);
        $allowed = self::allowed();
        $sel = array_values(array_intersect((array) ($p['entities'] ?? []), array_keys($allowed)));
        $use = $sel ?: array_keys($allowed);
        $mode = in_array($p['mode'] ?? 'smart', ['smart', 'exact', 'contains', 'boolean'], true) ? $p['mode'] : 'smart';
        [$cond, $cb, $score, $sb, $tok] = self::condition((string) ($p['q'] ?? ''), $mode);
        $extra = '';
        $eb = [];
        if (!empty($p['node'])) {
            $extra .= ' AND i.node_id = ?';
            $eb[] = (int) $p['node'];
        }
        if (!empty($p['from']) && preg_match('/^\d{4}-\d\d-\d\d$/', $p['from'])) {
            $extra .= ' AND i.src_updated_at >= ?';
            $eb[] = $p['from'] . ' 00:00:00';
        }
        if (!empty($p['to']) && preg_match('/^\d{4}-\d\d-\d\d$/', $p['to'])) {
            $extra .= ' AND i.src_updated_at <= ?';
            $eb[] = $p['to'] . ' 23:59:59';
        }
        $cap = max(100, min(20000, (int) self::setting('max_results', '2000')));
        $newest = ($p['sort'] ?? '') === 'newest' || ($p['q'] ?? '') === '';
        $parts = [];
        $bind = [];
        foreach ($use as $e) {
            $c = $allowed[$e];
            [$vw, $vb] = $c['visible']($uid);
            $parts[] = "(SELECT i.id AS iid, i.entity, i.ref_id, ($score) AS score, i.src_updated_at AS upd FROM com_search_index i JOIN " . self::table($c) . " t ON t.id = i.ref_id
                WHERE i.entity = ? AND ($cond)$extra AND ({$c['index']['where']}) AND ($vw) ORDER BY " . ($newest ? 'upd' : 'score') . " DESC LIMIT " . $cap . ')';
            $bind = array_merge($bind, $sb, [$e], $cb, $eb, $vb);
        }
        $size = max(5, min(100, (int) ($p['size'] ?? 10)));
        $page = max(1, (int) ($p['page'] ?? 1));
        $res = ['rows' => [], 'total' => 0, 'facets' => [], 'pages' => 1, 'page' => $page, 'tokens' => $tok, 'ms' => 0, 'capped' => false, 'error' => null];
        if (!$parts) {
            return $res;
        }
        $union = implode(' UNION ALL ', $parts);
        try {
            // 1 truy van duy nhat: toi da $cap ung vien tot nhat da qua kiem quyen; thong ke + phan trang tinh o PHP
            $all = Repo::all("SELECT u.iid, u.entity, u.ref_id, u.score, u.upd FROM ($union) u ORDER BY " . ($newest ? 'u.upd DESC, u.score DESC' : 'u.score DESC, u.upd DESC') . " LIMIT $cap", $bind);
        } catch (\Throwable $e) {
            $res['error'] = $e->getMessage();
            return $res;
        }
        foreach ($all as $h) {
            $res['facets'][$h['entity']] = ($res['facets'][$h['entity']] ?? 0) + 1;
        }
        $res['total'] = count($all);
        $res['capped'] = $res['total'] >= $cap;
        $res['pages'] = max(1, (int) ceil($res['total'] / $size));
        $page = $res['page'] = min($page, $res['pages']);
        $hits = array_slice($all, ($page - 1) * $size, $size);
        if ($hits) {
            [$ph, $ib] = Repo::in(array_column($hits, 'iid'));
            $docs = array_column(Repo::all("SELECT id, code, title, body, node_id FROM com_search_index WHERE id IN ($ph)", $ib), null, 'id');
            $nodes = [];
            foreach (Repo::all('SELECT id, code FROM sys_org_nodes WHERE id IN (' . implode(',', array_unique(array_map('intval', array_filter(array_column($docs, 'node_id'))) ?: [0])) . ')') as $n) {
                $nodes[$n['id']] = $n['code'];
            }
            $len = max(80, min(600, (int) self::setting('snippet_len', '220')));
            foreach ($hits as $h) {
                $d = $docs[$h['iid']] ?? null;
                if (!$d) {
                    continue;
                }
                $c = $allowed[$h['entity']];
                $res['rows'][] = ['entity' => $h['entity'], 'icon' => $c['icon'], 'label' => $c['label'], 'url' => str_replace('{id}', (string) $h['ref_id'], $c['url']), 'id' => (int) $h['ref_id'],
                    'code' => $d['code'], 'title_html' => self::snippet((string) $d['title'], $tok, 300, false), 'code_html' => self::snippet((string) $d['code'], $tok, 120, false),
                    'snippet' => self::snippet((string) $d['body'], $tok, $len), 'node' => $nodes[$d['node_id']] ?? null, 'upd' => $h['upd'], 'score' => round((float) $h['score'], 2)];
            }
        }
        $res['ms'] = (int) round((microtime(true) - $t0) * 1000);
        return $res;
    }

    /** Goi y nhanh (ma/tieu de bat dau bang...), toi da 8. @return array<int,array{label:string,code:?string,title:string,url:string,icon:string}> */
    public static function suggest(string $q, int $uid): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $allowed = self::allowed();
        $l = Repo::likeEscape(self::fold($q)) . '%';
        $out = [];
        foreach ($allowed as $e => $c) {
            [$vw, $vb] = $c['visible']($uid);
            $rows = Repo::all("SELECT i.ref_id, i.code, i.title FROM com_search_index i JOIN " . self::table($c) . " t ON t.id = i.ref_id WHERE i.entity = ? AND (i.code_f LIKE ? OR i.title_f LIKE ?) AND ({$c['index']['where']}) AND ($vw) ORDER BY i.code_f = ? DESC, i.title LIMIT 3",
                array_merge([$e, $l, $l], $vb, [self::fold($q)]));
            foreach ($rows as $r) {
                $out[] = ['label' => t($c['label']), 'code' => $r['code'], 'title' => $r['title'], 'icon' => $c['icon'], 'url' => url(str_replace('{id}', (string) $r['ref_id'], $c['url']))];
            }
            if (count($out) >= 8) {
                break;
            }
        }
        return array_slice($out, 0, 8);
    }

    public static function log(?int $uid, string $kw, string $mode, array $entities, int $count, int $ms): void
    {
        if (self::setting('log_enabled', '1') !== '1' || trim($kw) === '') {
            return;
        }
        Repo::exec('INSERT INTO com_search_logs (user_id, keyword, mode, entities, result_count, duration_ms, created_at) VALUES (?,?,?,?,?,?,?)', [$uid, mb_substr($kw, 0, 200), $mode, mb_substr(implode(',', $entities), 0, 290) ?: null, $count, $ms, Repo::now()]);
    }
}
