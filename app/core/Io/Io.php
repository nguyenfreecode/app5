<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Repo;

/** Engine nhap/xuat: doc CSV/TSV/JSON/XLSX, xac thuc truoc khi nhap (chay thu), nhap trong 1 giao dich, xuat CSV/XLSX/PDF/JSON. */
final class Io
{
    public const MAX_ROWS = 20000;
    public const MAX_EXPORT = 50000;
    public const MAX_ERR_STORE = 2000;
    public const SAMPLE_OK = 50;
    public const IMPORT_FORMATS = ['csv', 'tsv', 'json', 'xlsx'];
    public const EXPORT_FORMATS = ['csv', 'xlsx', 'pdf', 'json', 'tsv'];

    // ------------------------------------------------------------------ doi tuong
    /** @return array<string,IoEntity> */
    public static function entities(): array
    {
        static $list = null;
        if ($list === null) {
            $list = [];
            foreach ((array) require APP_PATH . '/config/entities.php' as $k => $cls) {
                if (class_exists($cls) && is_subclass_of($cls, IoEntity::class)) {
                    $list[$k] = new $cls();
                }
            }
        }
        return $list;
    }

    public static function entity(string $key): ?IoEntity
    {
        return self::entities()[$key] ?? null;
    }

    public static function formatAvailable(string $f): bool
    {
        return $f !== 'xlsx' || Xlsx::available();
    }

    // ------------------------------------------------------------------ doc file
    /** @return array{0:string[],1:array<int,array<int,string>>} tieu de, cac dong du lieu (khoa = so dong trong tep, dong 1 la tieu de) */
    public static function parse(string $path, string $format): array
    {
        if (!in_array($format, self::IMPORT_FORMATS, true)) {
            throw new \RuntimeException(t('io.err.format'));
        }
        $rows = match ($format) {
            'xlsx' => self::readXlsx($path),
            'json' => self::readJson($path),
            default => self::readCsv($path, $format === 'tsv' ? "\t" : null),
        };
        if (!$rows) {
            throw new \RuntimeException(t('io.err.empty_file'));
        }
        $first = array_key_first($rows);
        $header = array_map(fn($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $rows[$first]);
        unset($rows[$first]);
        // bo cac dong trong hoan toan
        $rows = array_filter($rows, fn($r) => (bool) array_filter($r, fn($c) => trim((string) $c) !== ''));
        if (count($rows) > self::MAX_ROWS) {
            throw new \RuntimeException(t('io.err.too_many_rows', ['max' => (string) self::MAX_ROWS]));
        }
        return [$header, $rows];
    }

    private static function readXlsx(string $path): array
    {
        if (!Xlsx::available()) {
            throw new \RuntimeException(t('io.err.no_zip'));
        }
        try {
            return Xlsx::read($path, self::MAX_ROWS + 2);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException(t('io.err.bad_file'));
        }
    }

    private static function readJson(string $path): array
    {
        $j = json_decode((string) file_get_contents($path), true, 8);
        if (is_array($j) && isset($j['data']) && is_array($j['data']) && !array_is_list($j)) {
            $j = $j['data'];
        }
        if (!is_array($j) || !$j || !array_is_list($j) || !is_array($j[0])) {
            throw new \RuntimeException(t('io.err.bad_file'));
        }
        $keys = [];
        foreach (array_slice($j, 0, 200) as $o) {
            foreach (is_array($o) ? array_keys($o) : [] as $k) {
                $keys[(string) $k] = true;
            }
        }
        $keys = array_keys($keys);
        $rows = [1 => $keys];
        foreach ($j as $i => $o) {
            $line = [];
            foreach ($keys as $k) {
                $v = is_array($o) ? ($o[$k] ?? '') : '';
                $line[] = is_bool($v) ? ($v ? '1' : '0') : (is_scalar($v) ? (string) $v : '');
            }
            $rows[$i + 2] = $line;
        }
        return $rows;
    }

    private static function readCsv(string $path, ?string $delim): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $conv = @iconv('CP1258', 'UTF-8//IGNORE', $raw);
            $raw = $conv !== false && $conv !== '' ? $conv : (string) @iconv('CP1252', 'UTF-8//IGNORE', $raw);
        }
        if ($delim === null) {
            $line = strtok($raw, "\n") ?: '';
            $c = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
            arsort($c);
            $delim = array_key_first($c);
            if ($c[$delim] === 0) {
                $delim = ',';
            }
        }
        $h = fopen('php://temp', 'r+');
        fwrite($h, $raw);
        rewind($h);
        $rows = [];
        $n = 0;
        while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
            $n++;
            if ($r === [null]) {
                continue;
            }
            if (count($r) > 100) {
                $r = array_slice($r, 0, 100);
            }
            $rows[$n] = array_map(fn($c) => (string) $c, $r);
            if ($n > self::MAX_ROWS + 5) {
                break;
            }
        }
        fclose($h);
        return $rows;
    }

    // ------------------------------------------------------------------ anh xa cot
    private static function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', rtrim(trim($s), '*'))));
    }

    /** @return array{map:array<int,string>,missing:string[],unknown:string[],dup:string[]} */
    public static function mapHeader(IoEntity $e, array $header, string $mode): array
    {
        $names = [];
        $lang = di('lang');
        foreach ($e->columns() as $k => $c) {
            if (($c['import'] ?? true) === false) {
                continue;
            }
            $names[self::norm($k)] = $k;
            $names[self::norm(t($c['label']))] = $k;
            foreach ($lang->languages() as $l) {
                if ($tr = $lang->getIn($l['code'], $c['label'])) {
                    $names[self::norm($tr)] = $k;
                }
            }
        }
        $map = [];
        $unknown = [];
        $dup = [];
        $seen = [];
        foreach ($header as $i => $h) {
            if ($h === '') {
                continue;
            }
            $k = $names[self::norm($h)] ?? null;
            if ($k === null) {
                $unknown[] = $h;
            } elseif (isset($seen[$k])) {
                $dup[] = $h;
            } else {
                $seen[$k] = true;
                $map[$i] = $k;
            }
        }
        $need = $mode === 'update' ? [$e->naturalKey()] : array_keys(array_filter($e->columns(), fn($c) => !empty($c['required'])));
        $missing = array_values(array_map(fn($k) => t($e->columns()[$k]['label']), array_diff($need, array_values($map))));
        return ['map' => $map, 'missing' => $missing, 'unknown' => $unknown, 'dup' => $dup];
    }

    // ------------------------------------------------------------------ chuan hoa gia tri
    /** @return array{0:mixed,1:?string} */
    public static function normalize(array $col, string $v): array
    {
        $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '');
        if ($v === '') {
            return ['', null];
        }
        switch ($col['type']) {
            case 'number':
                $s = str_replace([' ', "\u{00A0}"], '', $v);
                if (str_contains($s, ',') && str_contains($s, '.')) {
                    $s = strrpos($s, ',') > strrpos($s, '.') ? str_replace('.', '', str_replace(',', '.', $s)) : str_replace(',', '', $s);
                } elseif (substr_count($s, ',') === 1) {
                    $s = str_replace(',', '.', $s);
                }
                if (!is_numeric($s) || !preg_match('/^-?\d+(\.\d+)?$/', $s)) {
                    return [$v, t('io.err.not_number', ['col' => t($col['label'])])];
                }
                return [$s, null];
            case 'date':
                $d = Xlsx::serialToDate($v);
                if (!$d && preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$#', $v, $m)) {
                    $d = checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null;
                } elseif (!$d && preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $v, $m)) {
                    $d = checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
                }
                return $d ? [$d, null] : [$v, t('io.err.not_date', ['col' => t($col['label'])])];
            case 'bool':
                $l = mb_strtolower($v);
                if (in_array($l, ['1', 'true', 'yes', 'y', 'x', 'có', 'co', '是'], true)) {
                    return ['1', null];
                }
                return in_array($l, ['0', 'false', 'no', 'n', 'không', 'khong', '否'], true) ? ['0', null] : [$v, t('io.err.not_bool', ['col' => t($col['label'])])];
            case 'enum':
                foreach ($col['enum'] as $k => $labelKey) {
                    if (strcasecmp($v, (string) $k) === 0 || strcasecmp($v, t($labelKey)) === 0) {
                        return [(string) $k, null];
                    }
                    foreach (di('lang')->languages() as $l) {
                        if (strcasecmp($v, (string) di('lang')->getIn($l['code'], $labelKey)) === 0) {
                            return [(string) $k, null];
                        }
                    }
                }
                return [$v, t('io.err.not_in_list', ['col' => t($col['label']), 'list' => implode(', ', array_keys($col['enum']))])];
            default:
                if (isset($col['max']) && mb_strlen($v) > (int) $col['max']) {
                    return [$v, t('io.err.too_long', ['col' => t($col['label']), 'max' => (string) $col['max']])];
                }
                return [$v, null];
        }
    }

    // ------------------------------------------------------------------ xu ly cac dong
    /**
     * Chay thu ($apply=false) hoac ghi that ($apply=true) toan bo cac dong.
     * @return array{total:int,ok:int,error:int,inserted:int,updated:int,skipped:int,rows:array<int,array>}
     *   rows: chi cac dong loi (toi da MAX_ERR_STORE) + SAMPLE_OK dong hop le dau tien
     */
    public static function process(IoEntity $e, array $header, array $rows, string $mode, bool $apply): array
    {
        $cols = $e->columns();
        $hm = self::mapHeader($e, $header, $mode);
        $key = $e->naturalKey();
        $res = ['total' => count($rows), 'ok' => 0, 'error' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'rows' => []];
        $ctx = [];
        $seen = [];
        $store = function (int $no, string $status, string $action, ?string $msg, array $data) use (&$res): void {
            if ($status === 'error' && $res['error'] > self::MAX_ERR_STORE) {
                return;
            }
            if ($status === 'ok' && $res['ok'] > self::SAMPLE_OK) {
                return;
            }
            if (isset($data['password'])) {
                $data['password'] = '***';
            }
            $res['rows'][] = ['row_no' => $no, 'status' => $status, 'action' => $action, 'message' => $msg !== null ? mb_substr($msg, 0, 500) : null,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE)];
        };
        foreach ($rows as $no => $line) {
            $row = [];
            $err = null;
            foreach ($hm['map'] as $i => $k) {
                [$val, $e1] = self::normalize($cols[$k], (string) ($line[$i] ?? ''));
                $row[$k] = $val;
                $err ??= $e1;
            }
            $kv = (string) ($row[$key] ?? '');
            $existing = null;
            $action = 'none';
            if (!$err && $kv === '') {
                $err = t('io.err.key_required', ['col' => t($cols[$key]['label'])]);
            }
            if (!$err) {
                $sk = mb_strtolower($kv);
                if (isset($seen[$sk])) {
                    $err = t('io.err.dup_in_file', ['row' => (string) $seen[$sk]]);
                }
                $seen[$sk] ??= $no;
            }
            if (!$err) {
                $existing = $e->find($kv);
                if ($existing && !empty($existing['_deleted'])) {
                    $err = t('io.err.in_trash');
                } elseif ($mode === 'insert' && $existing) {
                    $err = t('io.err.exists');
                } elseif ($mode === 'update' && !$existing) {
                    $err = t('io.err.not_found');
                } else {
                    $action = $existing ? 'update' : 'insert';
                }
            }
            if (!$err && $action === 'insert') {
                foreach ($cols as $k => $c) {
                    if (!empty($c['required']) && (($row[$k] ?? '') === '')) {
                        $err = t('io.err.required', ['col' => t($c['label'])]);
                        break;
                    }
                }
            }
            if (!$err && !$e->canImport($action)) {
                $err = t('msg.forbidden');
            }
            if (!$err) {
                $err = $e->check($row, $existing, $action, $ctx);
            }
            if ($err) {
                $res['error']++;
                $res['skipped'] += $apply ? 1 : 0;
                $store((int) $no, 'error', 'none', $err, $row);
                continue;
            }
            if ($apply) {
                Repo::exec('SAVEPOINT io_row');
                try {
                    $action === 'insert' ? $e->insert($row) : $e->update($existing, $row);
                    Repo::exec('RELEASE SAVEPOINT io_row');
                    $action === 'insert' ? $res['inserted']++ : $res['updated']++;
                } catch (\Throwable $ex) {
                    Repo::exec('ROLLBACK TO SAVEPOINT io_row');
                    @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] IMPORT row ' . $no . ': ' . $ex->getMessage() . "\n", FILE_APPEND);
                    $res['error']++;
                    $res['skipped']++;
                    $store((int) $no, 'error', 'none', t('io.err.db'), $row);
                    continue;
                }
            }
            $res['ok']++;
            $store((int) $no, 'ok', $action, null, $row);
        }
        return $res;
    }

    // ------------------------------------------------------------------ xuat
    private static function guard(string $v): string
    {
        return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
    }

    /** @return array{bytes:string,name:string,mime:string,count:int} */
    public static function export(IoEntity $e, string $format, array $colKeys, array $filters = []): array
    {
        $all = $e->columns();
        $colKeys = array_values(array_filter($colKeys, fn($k) => isset($all[$k]) && ($all[$k]['export'] ?? true) !== false)) ?: array_keys(array_filter($all, fn($c) => ($c['export'] ?? true) !== false));
        $data = $e->load($filters, self::MAX_EXPORT);
        $labels = array_map(fn($k) => t($all[$k]['label']), $colKeys);
        $types = array_map(fn($k) => $all[$k]['type'] === 'number' ? 'number' : 'text', $colKeys);
        $matrix = array_map(fn($r) => array_map(fn($k) => (string) ($r[$k] ?? ''), $colKeys), $data);
        $base = 'export_' . str_replace('.', '_', $e->key()) . '_' . date('Ymd_His');
        switch ($format) {
            case 'xlsx':
                return ['bytes' => Xlsx::write($labels, $matrix, $types, $e->label()), 'name' => "$base.xlsx", 'count' => count($data),
                    'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            case 'json':
                $out = [];
                foreach ($data as $r) {
                    $o = [];
                    foreach ($colKeys as $k) {
                        $v = $r[$k] ?? null;
                        $o[$k] = $all[$k]['type'] === 'number' && is_numeric($v) ? $v + 0 : ($v === null ? '' : (string) $v);
                    }
                    $out[] = $o;
                }
                return ['bytes' => json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 'name' => "$base.json", 'mime' => 'application/json', 'count' => count($data)];
            case 'pdf':
                $hdr = [];
                foreach ($colKeys as $i => $k) {
                    $hdr[] = Pdf::supports($labels[$i]) ? $labels[$i] : $k;
                }
                return ['bytes' => Pdf::table($e->label(), $hdr, $matrix, date('Y-m-d H:i') . ' · ' . (string) (di('auth')->user()['username'] ?? '') . ' · ' . count($data)),
                    'name' => "$base.pdf", 'mime' => 'application/pdf', 'count' => count($data)];
            default: // csv, tsv
                $d = $format === 'tsv' ? "\t" : ',';
                $h = fopen('php://temp', 'r+');
                fputcsv($h, $labels, $d, '"', '');
                foreach ($matrix as $r) {
                    fputcsv($h, array_map(fn($v, $i) => $types[$i] === 'number' ? $v : self::guard($v), $r, array_keys($r)), $d, '"', '');
                }
                rewind($h);
                return ['bytes' => "\xEF\xBB\xBF" . stream_get_contents($h), 'name' => "$base." . ($format === 'tsv' ? 'tsv' : 'csv'), 'mime' => 'text/csv', 'count' => count($data)];
        }
    }

    /** Mau nhap: dong tieu de (* = bat buoc) + 1 dong vi du. @return array{bytes:string,name:string,mime:string} */
    public static function template(IoEntity $e, string $format): array
    {
        $cols = array_filter($e->columns(), fn($c) => ($c['import'] ?? true) !== false);
        $labels = [];
        $sample = [];
        foreach ($cols as $k => $c) {
            $labels[] = t($c['label']) . (!empty($c['required']) ? ' *' : '');
            $sample[] = (string) ($c['sample'] ?? '');
        }
        $base = 'template_' . str_replace('.', '_', $e->key());
        if ($format === 'xlsx') {
            return ['bytes' => Xlsx::write($labels, [$sample], [], $e->label()), 'name' => "$base.xlsx", 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        }
        if ($format === 'json') {
            return ['bytes' => json_encode([array_combine(array_keys($cols), $sample)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'name' => "$base.json", 'mime' => 'application/json'];
        }
        $h = fopen('php://temp', 'r+');
        $d = $format === 'tsv' ? "\t" : ',';
        fputcsv($h, $labels, $d, '"', '');
        fputcsv($h, $sample, $d, '"', '');
        rewind($h);
        return ['bytes' => "\xEF\xBB\xBF" . stream_get_contents($h), 'name' => "$base." . ($format === 'tsv' ? 'tsv' : 'csv'), 'mime' => 'text/csv'];
    }
}
