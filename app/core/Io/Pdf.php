<?php
declare(strict_types=1);

namespace App\Core\Io;

/**
 * Bo ghi PDF thuan PHP cho bao cao dang bang (khong phu thuoc thu vien ngoai, hoat dong offline).
 * Nhung nguyen phong DejaVu Sans (Type0/CIDFontType2, Identity-H) nen hien thi dung tieng Viet; ky tu ngoai phong (vd chu Han) thay bang '?'.
 * Phong chu DejaVu: app/fonts/ (giay phep trong app/fonts/LICENSE_DEJAVU).
 */
final class Pdf
{
    private static ?array $font = null;

    private static function font(): array
    {
        if (self::$font) {
            return self::$font;
        }
        $path = APP_PATH . '/fonts/DejaVuSans.ttf';
        $d = (string) file_get_contents($path);
        $u16 = fn(int $o) => unpack('n', substr($d, $o, 2))[1];
        $s16 = fn(int $o) => unpack('n', substr($d, $o, 2))[1] >= 0x8000 ? unpack('n', substr($d, $o, 2))[1] - 0x10000 : unpack('n', substr($d, $o, 2))[1];
        $u32 = fn(int $o) => unpack('N', substr($d, $o, 4))[1];
        $tables = [];
        $n = $u16(4);
        for ($i = 0; $i < $n; $i++) {
            $o = 12 + $i * 16;
            $tables[substr($d, $o, 4)] = [$u32($o + 8), $u32($o + 12)];
        }
        $upem = $u16($tables['head'][0] + 18);
        $bbox = [$s16($tables['head'][0] + 36), $s16($tables['head'][0] + 38), $s16($tables['head'][0] + 40), $s16($tables['head'][0] + 42)];
        $asc = $s16($tables['hhea'][0] + 4);
        $desc = $s16($tables['hhea'][0] + 6);
        $nh = $u16($tables['hhea'][0] + 34);
        $hm = $tables['hmtx'][0];
        $adv = [];
        for ($g = 0; $g < $nh; $g++) {
            $adv[$g] = $u16($hm + $g * 4);
        }
        // cmap: uu tien (3,10) format 12, sau do (3,1) format 4
        $cm = $tables['cmap'][0];
        $map = [];
        $sub = [];
        for ($i = 0, $c = $u16($cm + 2); $i < $c; $i++) {
            $sub[] = [$u16($cm + 4 + $i * 8), $u16($cm + 6 + $i * 8), $u32($cm + 8 + $i * 8)];
        }
        foreach ($sub as [$pl, $en, $off]) {
            $o = $cm + $off;
            $fmt = $u16($o);
            if ($pl === 3 && $en === 1 && $fmt === 4 && !$map) {
                $segX2 = $u16($o + 6);
                $segs = intdiv($segX2, 2);
                $endO = $o + 14;
                $startO = $endO + $segX2 + 2;
                $deltaO = $startO + $segX2;
                $rangeO = $deltaO + $segX2;
                for ($s = 0; $s < $segs; $s++) {
                    $end = $u16($endO + $s * 2);
                    $start = $u16($startO + $s * 2);
                    $delta = $u16($deltaO + $s * 2);
                    $ro = $u16($rangeO + $s * 2);
                    for ($ch = $start; $ch <= $end && $ch < 0xFFFF; $ch++) {
                        if ($ro === 0) {
                            $gid = ($ch + $delta) & 0xFFFF;
                        } else {
                            $p = $rangeO + $s * 2 + $ro + ($ch - $start) * 2;
                            $gid = $u16($p);
                            if ($gid) {
                                $gid = ($gid + $delta) & 0xFFFF;
                            }
                        }
                        if ($gid) {
                            $map[$ch] = $gid;
                        }
                    }
                }
            }
        }
        if (!$map) {
            throw new \RuntimeException('font cmap');
        }
        return self::$font = ['data' => $d, 'upem' => $upem, 'bbox' => $bbox, 'asc' => $asc, 'desc' => $desc, 'adv' => $adv, 'nh' => $nh, 'map' => $map];
    }

    /** Chuoi co hien thi duoc het bang phong khong? */
    public static function supports(string $s): bool
    {
        $m = self::font()['map'];
        foreach (self::chars($s) as $c) {
            if ($c >= 32 && !isset($m[$c])) {
                return false;
            }
        }
        return true;
    }

    /** @return int[] */
    private static function chars(string $s): array
    {
        $out = [];
        foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            $out[] = mb_ord($ch, 'UTF-8');
        }
        return $out;
    }

    /** Do rong chuoi (don vi 1/1000 em * size). */
    private static function width(string $s, float $size): float
    {
        $f = self::font();
        $w = 0;
        foreach (self::chars($s) as $c) {
            $w += self::cw($c);
        }
        return $w * $size / 1000;
    }

    private static function cw(int $c): int
    {
        $f = self::font();
        $gid = $f['map'][$c] ?? ($f['map'][63] ?? 0);
        $a = $f['adv'][min($gid, $f['nh'] - 1)] ?? 0;
        return (int) round($a * 1000 / $f['upem']);
    }

    /** Ngat dong theo do rong. @return string[] */
    private static function wrap(string $s, float $size, float $maxW, int $maxLines): array
    {
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $s) as $para) {
            $cur = '';
            foreach (self::chars($para) as $c) {
                $ch = mb_chr($c, 'UTF-8');
                if (self::width($cur . $ch, $size) > $maxW && $cur !== '') {
                    // uu tien ngat tai khoang trang
                    $sp = strrpos($cur, ' ');
                    if ($sp !== false && $sp > 0 && $ch !== ' ') {
                        $lines[] = substr($cur, 0, $sp);
                        $cur = substr($cur, $sp + 1) . $ch;
                    } else {
                        $lines[] = $cur;
                        $cur = $ch;
                    }
                } else {
                    $cur .= $ch;
                }
            }
            $lines[] = $cur;
        }
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1]) . '…';
        }
        return $lines;
    }

    private static function hex(string $s, array &$used): string
    {
        $f = self::font();
        $h = '';
        foreach (self::chars($s) as $c) {
            if ($c < 32) {
                continue;
            }
            $gid = $f['map'][$c] ?? ($f['map'][63] ?? 0);
            $uc = isset($f['map'][$c]) ? $c : 63;
            $used[$gid] = $uc;
            $h .= sprintf('%04X', $gid);
        }
        return '<' . $h . '>';
    }

    /**
     * Bang du lieu A4 ngang, tieu de lap lai moi trang, danh so trang.
     * @param string[] $header  @param array<int,array<int,string>> $rows
     */
    public static function table(string $title, array $header, array $rows, string $subtitle = ''): string
    {
        $pw = 841.89;
        $ph = 595.28;
        $m = 28.0;
        $size = 8.0;
        $lh = 10.5;
        $pad = 3.0;
        $cols = count($header);
        // do rong cot theo noi dung (lay mau toi da 300 dong), co gioi han
        $want = [];
        foreach ($header as $i => $h) {
            $want[$i] = self::width((string) $h, $size) + 2 * $pad;
        }
        foreach (array_slice($rows, 0, 300) as $r) {
            foreach ($header as $i => $_) {
                $want[$i] = max($want[$i], min(self::width((string) ($r[$i] ?? ''), $size) + 2 * $pad, 220));
            }
        }
        $avail = $pw - 2 * $m;
        $sum = array_sum($want);
        $wid = [];
        $scale = $sum > $avail ? $avail / $sum : 1;
        foreach ($want as $i => $w) {
            $wid[$i] = max(22.0, $w * $scale);
        }
        $k = array_sum($wid);
        if ($k > $avail) {
            foreach ($wid as $i => $w) {
                $wid[$i] = $w * $avail / $k;
            }
        }
        $used = [];
        $pages = [];
        $cur = '';
        $y = 0.0;
        $newPage = function () use (&$cur, &$y, &$pages, $ph, $m, $title, $subtitle, $size, &$used) {
            if ($cur !== '') {
                $pages[] = $cur;
            }
            $cur = '';
            $y = $ph - $m;
            $cur .= sprintf("BT /F1 11 Tf 2 Tr 0.25 w %.2F %.2F Td %s Tj ET\n", $m, $y - 9, self::hex($title, $used));
            $y -= 14;
            if ($subtitle !== '') {
                $cur .= sprintf("BT /F1 8 Tf 0 Tr 0.4 g %.2F %.2F Td %s Tj 0 g ET\n", $m, $y - 7, self::hex($subtitle, $used));
                $y -= 11;
            }
            $y -= 6;
        };
        $drawRow = function (array $cells, bool $head) use (&$cur, &$y, $wid, $size, $lh, $pad, $m, &$used): void {
            $wrapped = [];
            $maxL = 1;
            foreach ($cells as $i => $c) {
                $wrapped[$i] = self::wrap((string) $c, $size, $wid[$i] - 2 * $pad, 6);
                $maxL = max($maxL, count($wrapped[$i]));
            }
            $h = $maxL * $lh + 2 * 2;
            $x = $m;
            if ($head) {
                $cur .= sprintf("0.91 0.93 0.94 rg %.2F %.2F %.2F %.2F re f 0 g\n", $m, $y - $h, array_sum($wid), $h);
            }
            foreach ($wrapped as $i => $lines) {
                foreach ($lines as $li => $ln) {
                    if ($ln === '') {
                        continue;
                    }
                    $cur .= sprintf("BT /F1 %.1F Tf %d Tr 0.25 w %.2F %.2F Td %s Tj ET\n", $size, $head ? 2 : 0, $x + $pad, $y - 2 - ($li + 1) * $lh + 3, self::hex($ln, $used));
                }
                $x += $wid[$i];
            }
            $cur .= sprintf("0.8 G 0.4 w %.2F %.2F m %.2F %.2F l S 0 G\n", $m, $y - $h, $m + array_sum($wid), $y - $h);
            $y -= $h;
        };
        $newPage();
        $drawRow($header, true);
        foreach ($rows as $r) {
            $cells = [];
            foreach ($header as $i => $_) {
                $cells[$i] = (string) ($r[$i] ?? '');
            }
            // chieu cao dong de ngat trang
            $need = 0;
            foreach ($cells as $i => $c) {
                $need = max($need, count(self::wrap($c, $size, $wid[$i] - 2 * $pad, 6)));
            }
            if ($y - ($need * $lh + 4) < $m + 14) {
                $newPage();
                $drawRow($header, true);
            }
            $drawRow($cells, false);
        }
        $pages[] = $cur;
        // so trang
        $np = count($pages);
        foreach ($pages as $i => &$pg) {
            $pg .= sprintf("BT /F1 7 Tf 0.4 g %.2F %.2F Td %s Tj 0 g ET\n", $pw - $m - 40, $m - 12, self::hex(($i + 1) . ' / ' . $np, $used));
        }
        unset($pg);
        return self::assemble($pages, $used, $pw, $ph);
    }

    private static function assemble(array $pages, array $used, float $pw, float $ph): string
    {
        $f = self::font();
        $objs = [];
        $add = function (string $body) use (&$objs): int {
            $objs[] = $body;
            return count($objs);
        };
        $stream = fn(string $dict, string $data) => "<< $dict /Length " . strlen($data) . " >>\nstream\n$data\nendstream";
        $add(''); // 1 Catalog (dien sau)
        $add(''); // 2 Pages
        $fontObj = $add(''); // 3 Type0
        $cid = $add('');     // 4
        $desc = $add('');    // 5
        $ff = $add('');      // 6
        $tu = $add('');      // 7 ToUnicode
        $info = $add('<< /Producer (app5) /Title (Export) >>');
        $kids = [];
        foreach ($pages as $content) {
            $c = $add($stream('/Filter /FlateDecode', (string) gzcompress($content, 6)));
            $p = $add("<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . sprintf('%.2F %.2F', $pw, $ph) . "] /Resources << /Font << /F1 3 0 R >> >> /Contents $c 0 R >>");
            $kids[] = "$p 0 R";
        }
        $objs[0] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[1] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objs[$fontObj - 1] = '<< /Type /Font /Subtype /Type0 /BaseFont /DejaVuSans /Encoding /Identity-H /DescendantFonts [4 0 R] /ToUnicode 7 0 R >>';
        ksort($used);
        $w = '';
        foreach ($used as $gid => $_) {
            $a = $f['adv'][min($gid, $f['nh'] - 1)] ?? 0;
            $w .= $gid . ' [' . (int) round($a * 1000 / $f['upem']) . '] ';
        }
        $objs[$cid - 1] = "<< /Type /Font /Subtype /CIDFontType2 /BaseFont /DejaVuSans /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 5 0 R /CIDToGIDMap /Identity /DW 600 /W [ $w] >>";
        $k = 1000 / $f['upem'];
        $objs[$desc - 1] = sprintf('<< /Type /FontDescriptor /FontName /DejaVuSans /Flags 32 /FontBBox [%d %d %d %d] /ItalicAngle 0 /Ascent %d /Descent %d /CapHeight %d /StemV 80 /FontFile2 6 0 R >>',
            $f['bbox'][0] * $k, $f['bbox'][1] * $k, $f['bbox'][2] * $k, $f['bbox'][3] * $k, $f['asc'] * $k, $f['desc'] * $k, 729 * $k);
        $objs[$ff - 1] = $stream('/Filter /FlateDecode /Length1 ' . strlen($f['data']), (string) gzcompress($f['data'], 6));
        $bf = '';
        foreach ($used as $gid => $uc) {
            $bf .= sprintf("<%04X> <%04X> <%s>\n", $gid, $gid, strtoupper(bin2hex(mb_convert_encoding(mb_chr($uc, 'UTF-8'), 'UTF-16BE', 'UTF-8'))));
        }
        $cmap = "/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def /CMapName /Adobe-Identity-UCS def /CMapType 2 def 1 begincodespacerange <0000> <FFFF> endcodespacerange\n";
        foreach (array_chunk(explode("\n", trim($bf)), 100) as $chunk) {
            if ($chunk && $chunk[0] !== '') {
                $cmap .= count($chunk) . " beginbfchar\n" . implode("\n", array_map(fn($l) => preg_replace('/^<(\w+)> <\w+>/', '<$1>', $l), $chunk)) . "\nendbfchar\n";
            }
        }
        $cmap .= "endcmap CMapName currentdict /CMap defineresource pop end end";
        $objs[$tu - 1] = $stream('', $cmap);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[$i + 1] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }
        $x = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R /Info $info 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
