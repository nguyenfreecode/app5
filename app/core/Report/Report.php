<?php
declare(strict_types=1);

namespace App\Core\Report;

use App\Core\Cache\Cache;
use App\Core\Repo;

/**
 * Bo may bao cao (com_report): mau (JSON) + dataset khai bao -> SQL tham so hoa (khong nhan SQL tu do),
 * luon kem dieu kien phan quyen cua module nguon. Ket qua co the dem qua Cache (sys_cache, ns 'report').
 */
final class Report
{
    public const AGG = ['count', 'count_distinct', 'sum', 'avg', 'min', 'max'];
    public const OPS = [
        'text' => ['contains', 'eq', 'ne', 'starts', 'in', 'null', 'notnull'],
        'enum' => ['eq', 'ne', 'in', 'null', 'notnull'],
        'number' => ['eq', 'ne', 'gt', 'gte', 'lt', 'lte', 'between', 'null', 'notnull'],
        'date' => ['eq', 'gt', 'gte', 'lt', 'lte', 'between', 'null', 'notnull'],
    ];

    public static function setting(string $key, string $default = ''): string
    {
        try {
            $v = Repo::val('SELECT setting_value FROM com_report_settings WHERE setting_key = ?', [$key]);
            return $v === null ? $default : (string) $v;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function saveSetting(string $key, string $val): void
    {
        Repo::exec('INSERT INTO com_report_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $val]);
    }

    public static function datasets(): array
    {
        static $d = null;
        return $d ??= (array) (require APP_PATH . '/config/reports.php');
    }

    /** Dataset ma nguoi dung hien tai duoc phep dung. */
    public static function allowedDatasets(): array
    {
        $out = [];
        foreach (self::datasets() as $k => $d) {
            if (self::dsAllowed($k)) {
                $out[$k] = $d;
            }
        }
        return $out;
    }

    public static function dsAllowed(string $ds): bool
    {
        $d = self::datasets()[$ds] ?? null;
        if (!$d) {
            return false;
        }
        if ($d['perm'] !== '' && !can($d['perm'])) {
            return false;
        }
        if (is_string($d['visible'] ?? null)) {
            $p = \App\Core\Search\Search::config()[$d['visible']]['perm'] ?? '';
            if ($p !== '' && !can($p)) {
                return false;
            }
        }
        return true;
    }

    /* ---------------- quyen tren mau ---------------- */

    public static function userRoleIds(int $uid): array
    {
        return array_map('intval', array_column(Repo::all('SELECT DISTINCT role_id FROM sys_acl_user_roles WHERE user_id = ? AND deleted_at IS NULL', [$uid]), 'role_id'));
    }

    /** Dieu kien SQL (alias t) cho cac mau nguoi dung nhin thay. @return array{0:string,1:array} */
    public static function visibleTemplatesSql(int $uid): array
    {
        if (di('acl')->isSuper()) {
            return ['1=1', []];
        }
        [$ph, $b] = Repo::in(self::userRoleIds($uid) ?: [0]);
        return ["(t.owner_id = ? OR t.visibility = 'all' OR (t.visibility = 'roles' AND EXISTS (SELECT 1 FROM com_report_access a WHERE a.template_id = t.id AND a.role_id IN ($ph))))", array_merge([$uid], $b)];
    }

    public static function canRun(array $tpl, int $uid): bool
    {
        if ($tpl['deleted_at'] !== null || $tpl['status'] !== 'active' || !self::dsAllowed((string) $tpl['dataset'])) {
            return false;
        }
        [$sql, $b] = self::visibleTemplatesSql($uid);
        return (bool) Repo::val("SELECT COUNT(*) FROM com_report_templates t WHERE t.id = ? AND $sql", array_merge([(int) $tpl['id']], $b));
    }

    public static function canManage(array $tpl, int $uid): bool
    {
        return di('acl')->isSuper() || (int) $tpl['owner_id'] === $uid;
    }

    /* ---------------- dinh nghia mau ---------------- */

    public static function emptyDef(): array
    {
        return ['columns' => [], 'group' => [], 'aggs' => [], 'filters' => [], 'order' => ['field' => '', 'dir' => 'asc'], 'chart' => 'none'];
    }

    public static function def(array $tpl): array
    {
        $d = json_decode((string) $tpl['definition'], true);
        return is_array($d) ? $d + self::emptyDef() : self::emptyDef();
    }

    /** Lam sach du lieu form thanh dinh nghia hop le theo dataset. @return array{0:?array,1:?string} [def, loi] */
    public static function normalize(string $ds, array $in): array
    {
        $fields = self::datasets()[$ds]['fields'] ?? null;
        if (!$fields) {
            return [null, 'rpt.err.dataset'];
        }
        $def = self::emptyDef();
        foreach ((array) ($in['columns'] ?? []) as $c) {
            if (isset($fields[$c]) && !in_array($c, $def['columns'], true)) {
                $def['columns'][] = $c;
            }
        }
        foreach ((array) ($in['group'] ?? []) as $g) {
            if (isset($fields[$g]) && !in_array($g, $def['group'], true) && count($def['group']) < 3) {
                $def['group'][] = $g;
            }
        }
        foreach ((array) ($in['agg_fn'] ?? []) as $i => $fn) {
            $f = (string) (($in['agg_field'] ?? [])[$i] ?? '*');
            if (!in_array($fn, self::AGG, true) || count($def['aggs']) >= 4) {
                continue;
            }
            if ($fn === 'count' && ($f === '*' || $f === '')) {
                $def['aggs'][] = ['fn' => 'count', 'field' => '*'];
            } elseif (isset($fields[$f])) {
                $t = $fields[$f][2];
                if (in_array($fn, ['sum', 'avg'], true) && $t !== 'number') {
                    continue;
                }
                $def['aggs'][] = ['fn' => $fn, 'field' => $f];
            }
        }
        if ($def['group'] && !$def['aggs']) {
            $def['aggs'][] = ['fn' => 'count', 'field' => '*'];
        }
        foreach ((array) ($in['f_field'] ?? []) as $i => $f) {
            $type = $fields[$f][2] ?? null;
            $op = (string) (($in['f_op'] ?? [])[$i] ?? '');
            if (!$type || !in_array($op, self::OPS[$type], true) || count($def['filters']) >= 6) {
                continue;
            }
            $ask = !empty(($in['f_ask'] ?? [])[$i]);
            $v1 = trim((string) (($in['f_v1'] ?? [])[$i] ?? ''));
            $v2 = trim((string) (($in['f_v2'] ?? [])[$i] ?? ''));
            if (!in_array($op, ['null', 'notnull'], true) && !$ask && $v1 === '') {
                continue;
            }
            $def['filters'][] = ['field' => $f, 'op' => $op, 'v1' => mb_substr($v1, 0, 200), 'v2' => mb_substr($v2, 0, 200), 'ask' => $ask ? 1 : 0];
        }
        if (!$def['group'] && !$def['aggs'] && !$def['columns']) {
            return [null, 'rpt.err.empty'];
        }
        $of = (string) ($in['order_field'] ?? '');
        if (isset($fields[$of]) || preg_match('/^a[0-3]$/', $of) && isset($def['aggs'][(int) substr($of, 1)])) {
            $def['order'] = ['field' => $of, 'dir' => (($in['order_dir'] ?? '') === 'desc') ? 'desc' : 'asc'];
        }
        $def['chart'] = in_array($in['chart'] ?? '', ['bar', 'line'], true) ? $in['chart'] : 'none';
        return [$def, null];
    }

    public static function isSummary(array $def): bool
    {
        return (bool) ($def['group'] || $def['aggs']);
    }

    /** Gia tri ngay co the dung moc tuong doi: today, month_start, year_start, -30d. */
    private static function dateVal(string $v): ?string
    {
        $v = trim($v);
        return match (true) {
            $v === 'today' => date('Y-m-d'),
            $v === 'month_start' => date('Y-m-01'),
            $v === 'year_start' => date('Y-01-01'),
            (bool) preg_match('/^-(\d{1,4})d$/', $v, $m) => date('Y-m-d', strtotime('-' . $m[1] . ' days')),
            (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false => $v,
            default => null,
        };
    }

    /** Cac bo loc "hoi khi chay": @return array<int,array> kem chi so. */
    public static function askFilters(array $def): array
    {
        $o = [];
        foreach ($def['filters'] as $i => $f) {
            if (!empty($f['ask'])) {
                $o[$i] = $f;
            }
        }
        return $o;
    }

    /* ---------------- thuc thi ---------------- */

    private static function cond(string $expr, string $type, string $op, string $v1, string $v2, array &$bind): ?string
    {
        if ($op === 'null') {
            return "$expr IS NULL";
        }
        if ($op === 'notnull') {
            return "$expr IS NOT NULL";
        }
        $val = function (string $v) use ($type) {
            return match ($type) {
                'number' => is_numeric(str_replace(',', '.', $v)) ? (float) str_replace(',', '.', $v) : null,
                'date' => self::dateVal($v),
                default => $v,
            };
        };
        if ($op === 'in') {
            $items = array_values(array_filter(array_map('trim', explode(',', $v1)), fn($x) => $x !== ''));
            if (!$items) {
                return null;
            }
            $items = array_slice($items, 0, 50);
            $bind = array_merge($bind, $items);
            return "$expr IN (" . implode(',', array_fill(0, count($items), '?')) . ')';
        }
        $a = $val($v1);
        if ($a === null || $a === '') {
            return null;
        }
        if ($op === 'between') {
            $b = $val($v2);
            if ($b === null) {
                return null;
            }
            if ($type === 'date') {
                $bind[] = $a . ' 00:00:00';
                $bind[] = $b . ' 23:59:59';
            } else {
                $bind[] = $a;
                $bind[] = $b;
            }
            return "$expr BETWEEN ? AND ?";
        }
        if ($type === 'date' && in_array($op, ['eq', 'gt', 'gte', 'lt', 'lte'], true)) {
            $day = (string) $a;
            return match ($op) {
                'eq' => (function () use ($expr, $day, &$bind) { $bind[] = $day . ' 00:00:00'; $bind[] = $day . ' 23:59:59'; return "$expr BETWEEN ? AND ?"; })(),
                'gt' => (function () use ($expr, $day, &$bind) { $bind[] = $day . ' 23:59:59'; return "$expr > ?"; })(),
                'gte' => (function () use ($expr, $day, &$bind) { $bind[] = $day . ' 00:00:00'; return "$expr >= ?"; })(),
                'lt' => (function () use ($expr, $day, &$bind) { $bind[] = $day . ' 00:00:00'; return "$expr < ?"; })(),
                'lte' => (function () use ($expr, $day, &$bind) { $bind[] = $day . ' 23:59:59'; return "$expr <= ?"; })(),
            };
        }
        switch ($op) {
            case 'eq': $bind[] = $a; return "$expr = ?";
            case 'ne': $bind[] = $a; return "($expr <> ? OR $expr IS NULL)";
            case 'gt': $bind[] = $a; return "$expr > ?";
            case 'gte': $bind[] = $a; return "$expr >= ?";
            case 'lt': $bind[] = $a; return "$expr < ?";
            case 'lte': $bind[] = $a; return "$expr <= ?";
            case 'contains': $bind[] = '%' . Repo::likeEscape((string) $a) . '%'; return "$expr LIKE ?";
            case 'starts': $bind[] = Repo::likeEscape((string) $a) . '%'; return "$expr LIKE ?";
        }
        return null;
    }

    /** Cot ket qua: [key,label,type,numeric]. */
    public static function columns(string $ds, array $def): array
    {
        $fields = self::datasets()[$ds]['fields'];
        $cols = [];
        if (self::isSummary($def)) {
            foreach ($def['group'] as $g) {
                $cols[] = ['g:' . $g, t($fields[$g][0]), $fields[$g][2], false];
            }
            foreach ($def['aggs'] as $i => $a) {
                $lab = t('rpt.agg.' . $a['fn']) . ($a['field'] === '*' ? '' : ' ' . t($fields[$a['field']][0]));
                $cols[] = ['a' . $i, $lab, 'number', true];
            }
        } else {
            foreach ($def['columns'] as $c) {
                $cols[] = ['c:' . $c, t($fields[$c][0]), $fields[$c][2], $fields[$c][2] === 'number'];
            }
        }
        return $cols;
    }

    /**
     * Chay mau. @param array $params  gia tri cho bo loc "hoi khi chay": ['f<i>' => v1, 'f<i>b' => v2]
     * @return array{cols:array,rows:array,truncated:bool,ms:int,cached:bool,total:?array}
     */
    public static function run(array $tpl, array $params, int $uid, int $limit, bool $refresh = false): array
    {
        $ds = (string) $tpl['dataset'];
        $d = self::datasets()[$ds];
        $def = self::def($tpl);
        $ttl = (int) $tpl['cache_ttl'];
        $key = 'r' . $tpl['id'] . ':' . ($tpl['updated_at'] ?? $tpl['created_at']) . ':u' . $uid . ':' . $limit . ':' . sha1(json_encode($params));
        if ($ttl > 0 && !$refresh) {
            $c = Cache::get('report', $key, $hit);
            if ($hit && is_array($c)) {
                $c['cached'] = true;
                return $c;
            }
        }
        $t0 = microtime(true);
        $fields = $d['fields'];
        $bind = [];
        if (is_callable($d['from'])) {
            [$from, $fb] = $d['from']($uid);
            $bind = $fb;
        } else {
            $from = $d['from'];
        }
        $where = [$d['where']];
        $vis = $d['visible'];
        if (is_string($vis)) {
            $vis = \App\Core\Search\Search::config()[$vis]['visible'];
        }
        [$vs, $vb] = $vis($uid);
        $where[] = $vs;
        $bind = array_merge($bind, $vb);
        foreach ($def['filters'] as $i => $f) {
            [$label, $expr, $type] = $fields[$f['field']];
            $v1 = $f['v1'];
            $v2 = $f['v2'];
            if (!empty($f['ask'])) {
                $v1 = trim((string) ($params['f' . $i] ?? ''));
                $v2 = trim((string) ($params['f' . $i . 'b'] ?? ''));
                if ($v1 === '' && !in_array($f['op'], ['null', 'notnull'], true)) {
                    continue; // bo loc trong -> bo qua
                }
            }
            $b = [];
            $c = self::cond($expr, $type, $f['op'], $v1, $v2, $b);
            if ($c !== null) {
                $where[] = $c;
                $bind = array_merge($bind, $b);
            }
        }
        $summary = self::isSummary($def);
        $sel = [];
        $grp = [];
        $ord = '';
        if ($summary) {
            foreach ($def['group'] as $i => $g) {
                $sel[] = $fields[$g][1] . ' AS g' . $i;
                $grp[] = 'g' . $i;
            }
            foreach ($def['aggs'] as $i => $a) {
                $e = $a['field'] === '*' ? '*' : $fields[$a['field']][1];
                $sel[] = match ($a['fn']) {
                    'count' => $a['field'] === '*' ? 'COUNT(*)' : "COUNT($e)",
                    'count_distinct' => "COUNT(DISTINCT $e)",
                    default => strtoupper($a['fn']) . "($e)",
                } . ' AS a' . $i;
            }
            $o = $def['order']['field'] ?? '';
            if (preg_match('/^a[0-3]$/', $o)) {
                $ord = $o . ' ' . ($def['order']['dir'] === 'desc' ? 'DESC' : 'ASC');
            } elseif ($o !== '' && ($gi = array_search($o, $def['group'], true)) !== false) {
                $ord = 'g' . $gi . ' ' . ($def['order']['dir'] === 'desc' ? 'DESC' : 'ASC');
            } elseif ($grp) {
                $ord = implode(', ', $grp);
            } else {
                $ord = '1';
            }
        } else {
            foreach ($def['columns'] as $i => $c) {
                $sel[] = $fields[$c][1] . ' AS c' . $i;
            }
            $o = $def['order']['field'] ?? '';
            $ci = $o !== '' ? array_search($o, $def['columns'], true) : false;
            $ord = $ci !== false ? 'c' . $ci . ' ' . ($def['order']['dir'] === 'desc' ? 'DESC' : 'ASC') : $d['order'];
        }
        $sql = 'SELECT ' . implode(', ', $sel) . " FROM $from WHERE " . implode(' AND ', array_map(fn($w) => "($w)", $where))
            . ($grp ? ' GROUP BY ' . implode(', ', $grp) : '') . " ORDER BY $ord LIMIT " . ($limit + 1);
        $rows = Repo::all($sql, $bind);
        $truncated = count($rows) > $limit;
        if ($truncated) {
            array_pop($rows);
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = array_values($r);
        }
        $cols = self::columns($ds, $def);
        $total = null;
        if ($summary && $def['aggs'] && !$truncated) {
            $total = [];
            $ng = count($def['group']);
            foreach ($def['aggs'] as $i => $a) {
                $total[$ng + $i] = in_array($a['fn'], ['count', 'sum'], true) ? array_sum(array_map(fn($r) => (float) $r[$ng + $i], $out)) : null;
            }
        }
        $res = ['cols' => $cols, 'rows' => $out, 'truncated' => $truncated, 'ms' => (int) round((microtime(true) - $t0) * 1000), 'cached' => false, 'total' => $total];
        if ($ttl > 0) {
            Cache::set('report', $key, $res, $ttl, $res['ms']);
        }
        return $res;
    }

    public static function fmt($v, array $col): string
    {
        if ($v === null) {
            return '';
        }
        if ($col[3]) {
            $f = (float) $v;
            return $f == floor($f) && abs($f) < 1e15 ? number_format($f, 0, '.', ',') : number_format($f, 2, '.', ',');
        }
        return (string) $v;
    }

    public static function logRun(array $tpl, int $uid, array $params, string $format, ?array $res, ?string $err = null): void
    {
        if (self::setting('record_history', '1') !== '1') {
            return;
        }
        try {
            Repo::exec('INSERT INTO com_report_runs (template_id, template_name, user_id, params, format, row_count, duration_ms, from_cache, status, error, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [(int) $tpl['id'], mb_substr((string) $tpl['name'], 0, 150), $uid, $params ? json_encode($params, JSON_UNESCAPED_UNICODE) : null, $format, $res ? count($res['rows']) : 0, $res['ms'] ?? 0, !empty($res['cached']) ? 1 : 0, $err ? 'error' : 'ok', $err ? mb_substr($err, 0, 300) : null, date('Y-m-d H:i:s')]);
            Repo::exec('UPDATE com_report_templates SET run_count = run_count + 1, last_run_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $tpl['id']]);
        } catch (\Throwable $e) {
        }
    }

    public static function purgeHistory(): void
    {
        Repo::exec('DELETE FROM com_report_runs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [max(1, (int) self::setting('history_days', '180'))]);
    }
}
