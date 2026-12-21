<?php
declare(strict_types=1);

namespace App\Core\Ai;

use App\Core\Report\Report;

/** Phan tich chuoi thoi gian theo thang va du bao (thong ke thuan, chay offline): tuyen tinh, TB truot, Holt, mua vu. Du lieu lay qua engine bao cao nen dung phan quyen. */
final class Forecast
{
    /** Dataset co the du bao: [truong thang, truong ngay, truong so (cho sum)]. */
    public static function datasets(): array
    {
        $out = [];
        foreach (Report::allowedDatasets() as $k => $d) {
            foreach ([['created_ym', 'created_at'], ['issued_ym', 'issued_at'], ['opened_ym', 'opened_at']] as [$ym, $dt]) {
                if (isset($d['fields'][$ym])) {
                    $nums = array_keys(array_filter($d['fields'], fn($f) => $f[2] === 'number'));
                    $out[$k] = ['ym' => $ym, 'dt' => $dt, 'nums' => $nums, 'label' => $d['label']];
                    break;
                }
            }
        }
        return $out;
    }

    /** @return array{labels:string[],values:float[]} cac thang day du truoc thang hien tai, thieu = 0 */
    public static function series(string $ds, string $measure, int $months, int $uid): array
    {
        $cfg = self::datasets()[$ds] ?? null;
        if (!$cfg) {
            throw new AiException('ai.err.dataset');
        }
        $months = max(6, min(60, $months));
        $start = date('Y-m-01', strtotime('-' . $months . ' months'));
        $agg = ['fn' => 'count', 'field' => '*'];
        if (str_starts_with($measure, 'sum:')) {
            $f = substr($measure, 4);
            if (!in_array($f, $cfg['nums'], true)) {
                throw new AiException('ai.err.dataset');
            }
            $agg = ['fn' => 'sum', 'field' => $f];
        }
        $def = ['columns' => [], 'group' => [$cfg['ym']], 'aggs' => [$agg], 'chart' => 'none', 'order' => ['field' => $cfg['ym'], 'dir' => 'asc'],
            'filters' => [['field' => $cfg['dt'], 'op' => 'gte', 'v1' => $start, 'v2' => '', 'ask' => 0], ['field' => $cfg['dt'], 'op' => 'lt', 'v1' => date('Y-m-01'), 'v2' => '', 'ask' => 0]]];
        $res = Report::run(['id' => 0, 'dataset' => $ds, 'definition' => json_encode($def), 'cache_ttl' => 0, 'updated_at' => '', 'created_at' => ''], [], $uid, 1000, true);
        $map = [];
        foreach ($res['rows'] as $r) {
            $map[(string) $r[0]] = (float) $r[1];
        }
        $labels = [];
        $vals = [];
        for ($i = $months; $i >= 1; $i--) {
            $k = date('Y-m', strtotime('-' . $i . ' months', strtotime(date('Y-m-15'))));
            $labels[] = $k;
            $vals[] = $map[$k] ?? 0.0;
        }
        return ['labels' => $labels, 'values' => $vals];
    }

    private static function linear(array $y): array
    {
        $n = count($y);
        $sx = $sy = $sxy = $sxx = 0.0;
        foreach ($y as $i => $v) {
            $sx += $i;
            $sy += $v;
            $sxy += $i * $v;
            $sxx += $i * $i;
        }
        $d = $n * $sxx - $sx * $sx;
        $b = $d != 0 ? ($n * $sxy - $sx * $sy) / $d : 0.0;
        return [$b, ($sy - $b * $sx) / $n];
    }

    /** Du bao $h buoc tiep theo bang phuong phap $m tu chuoi $y. @return float[] */
    private static function predict(string $m, array $y, int $h): array
    {
        $n = count($y);
        $out = [];
        switch ($m) {
            case 'linear':
                [$b, $a] = self::linear($y);
                for ($i = 0; $i < $h; $i++) {
                    $out[] = $a + $b * ($n + $i);
                }
                break;
            case 'ma':
                $k = min(3, $n);
                $avg = array_sum(array_slice($y, -$k)) / $k;
                $out = array_fill(0, $h, $avg);
                break;
            case 'holt':
                $al = 0.5;
                $be = 0.3;
                $l = $y[0];
                $t = $n > 1 ? $y[1] - $y[0] : 0;
                for ($i = 1; $i < $n; $i++) {
                    $pl = $l;
                    $l = $al * $y[$i] + (1 - $al) * ($l + $t);
                    $t = $be * ($l - $pl) + (1 - $be) * $t;
                }
                for ($i = 1; $i <= $h; $i++) {
                    $out[] = $l + $i * $t;
                }
                break;
            case 'seasonal':
                [$b, $a] = self::linear($y);
                $idx = array_fill(0, 12, [0.0, 0]);
                foreach ($y as $i => $v) {
                    $f = $a + $b * $i;
                    if ($f > 0) {
                        $idx[$i % 12][0] += $v / $f;
                        $idx[$i % 12][1]++;
                    }
                }
                for ($i = 0; $i < $h; $i++) {
                    $k = ($n + $i) % 12;
                    $si = $idx[$k][1] ? $idx[$k][0] / $idx[$k][1] : 1.0;
                    $out[] = ($a + $b * ($n + $i)) * $si;
                }
                break;
        }
        return array_map(fn($v) => max(0.0, $v), $out);
    }

    /** Sai so tuyet doi TB khi du bao lui 1 buoc tren 4 diem cuoi. */
    private static function backtest(string $m, array $y): float
    {
        $n = count($y);
        $err = 0.0;
        $c = 0;
        for ($i = max(4, $n - 4); $i < $n; $i++) {
            $p = self::predict($m, array_slice($y, 0, $i), 1)[0];
            $err += abs($p - $y[$i]);
            $c++;
        }
        return $c ? $err / $c : INF;
    }

    /** @return array{labels:array,actual:array,forecast:array,lower:array,upper:array,method:string,mae:float,mean:float,trend:float,growth:float,anomalies:array,next:float,flat:bool} */
    public static function run(array $labels, array $y, int $h, string $method = 'auto'): array
    {
        $n = count($y);
        $h = max(1, min(12, $h));
        $cands = ['linear', 'ma', 'holt'] + ($n >= 24 ? [3 => 'seasonal'] : []);
        $mae = [];
        foreach ($cands as $c) {
            $mae[$c] = self::backtest($c, $y);
        }
        if (!in_array($method, $cands, true)) {
            asort($mae);
            $method = (string) array_key_first($mae);
        }
        $fc = self::predict($method, $y, $h);
        // do lech chuan cua phan du de ve khoang 80%
        [$b, $a] = self::linear($y);
        $res = [];
        foreach ($y as $i => $v) {
            $res[] = $v - ($a + $b * $i);
        }
        $sd = $n > 2 ? sqrt(array_sum(array_map(fn($r) => $r * $r, $res)) / ($n - 2)) : 0.0;
        $mean = array_sum($y) / $n;
        $an = [];
        if ($sd > 0) {
            foreach ($res as $i => $r) {
                if (abs($r / $sd) > 2.5) {
                    $an[] = ['label' => $labels[$i], 'value' => $y[$i], 'z' => round($r / $sd, 1)];
                }
            }
        }
        $lastLabel = end($labels);
        $fl = [];
        $lo = [];
        $hi = [];
        for ($i = 1; $i <= $h; $i++) {
            $fl[] = date('Y-m', strtotime('+' . $i . ' months', strtotime($lastLabel . '-15')));
            $w = 1.28 * $sd * sqrt(1 + $i / max(1, $n));
            $lo[] = max(0.0, $fc[$i - 1] - $w);
            $hi[] = $fc[$i - 1] + $w;
        }
        $half = intdiv($n, 2);
        $first = array_sum(array_slice($y, 0, $half)) / max(1, $half);
        $second = array_sum(array_slice($y, $half)) / max(1, $n - $half);
        return ['labels' => $labels, 'actual' => $y, 'flabels' => $fl, 'forecast' => $fc, 'lower' => $lo, 'upper' => $hi, 'method' => $method, 'mae' => round($mae[$method] ?? 0.0, 2), 'mean' => $mean,
            'trend' => $b, 'growth' => $first > 0 ? round(($second - $first) * 100 / $first, 1) : 0.0, 'anomalies' => $an, 'next' => $fc[0], 'flat' => array_sum($y) == 0, 'all_mae' => $mae];
    }
}
