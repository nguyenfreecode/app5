<?php
declare(strict_types=1);

namespace App\Core\Io;

/** Doc / ghi XLSX toi thieu (ZipArchive + XML), khong phu thuoc thu vien ngoai. Yeu cau PHP extension zip. */
final class Xlsx
{
    public const MAX_ENTRY_BYTES = 64 * 1024 * 1024;

    public static function available(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    private static function colName(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function colIndex(string $ref): int
    {
        $n = 0;
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z]/', '', $ref))) as $ch) {
            $n = $n * 26 + ord($ch) - 64;
        }
        return $n - 1;
    }

    /**
     * Ghi file xlsx (1 sheet). Dong dau la tieu de (dam, co dinh). Tra ve noi dung nhi phan.
     * @param string[] $header  @param array<int,array> $rows  @param string[] $types text|number  theo cot
     */
    public static function write(array $header, array $rows, array $types = [], string $sheet = 'Data'): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xl');
        $z = new \ZipArchive();
        if ($z->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('zip');
        }
        $x = fn(string $s) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '', ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $x(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $sheet), 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE9ECEF"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach ($header as $i => $_) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . min(60, max(12, mb_strlen((string) $header[$i]) + 4)) . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        $cell = function (int $c, int $r, $v, bool $num, int $style = 0) use ($x): string {
            $ref = self::colName($c) . $r;
            if ($v === null || $v === '') {
                return $style ? '<c r="' . $ref . '" s="' . $style . '"/>' : '';
            }
            if ($num && is_numeric($v)) {
                return '<c r="' . $ref . '"><v>' . $v . '</v></c>';
            }
            return '<c r="' . $ref . '"' . ($style ? ' s="' . $style . '"' : '') . ' t="inlineStr"><is><t xml:space="preserve">' . $x((string) $v) . '</t></is></c>';
        };
        $xml .= '<row r="1">';
        foreach ($header as $c => $h) {
            $xml .= $cell($c, 1, (string) $h, false, 1);
        }
        $xml .= '</row>';
        $r = 1;
        foreach ($rows as $row) {
            $r++;
            $xml .= '<row r="' . $r . '">';
            foreach (array_values($row) as $c => $v) {
                $xml .= $cell($c, $r, is_scalar($v) || $v === null ? $v : json_encode($v, JSON_UNESCAPED_UNICODE), ($types[$c] ?? 'text') === 'number');
            }
            $xml .= '</row>';
        }
        $z->addFromString('xl/worksheets/sheet1.xml', $xml . '</sheetData></worksheet>');
        $z->close();
        $data = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $data;
    }

    /**
     * Doc sheet dau tien. Tra ve cac dong (mang chi so theo cot). Gioi han $maxRows, $maxCols de tranh cac file phinh to.
     * Cac o la chuoi; o kieu so tra ve dang chuoi so de giu nguyen (vd 0012 nhap kieu chuoi van la chuoi).
     * @return array<int,array<int,string>> khoa = so dong that trong sheet (bat dau 1)
     */
    public static function read(string $path, int $maxRows = 20001, int $maxCols = 100): array
    {
        $z = new \ZipArchive();
        if ($z->open($path) !== true) {
            throw new \RuntimeException('invalid xlsx');
        }
        try {
            $total = 0;
            for ($i = 0; $i < $z->numFiles; $i++) {
                $st = $z->statIndex($i);
                if ($st['size'] > self::MAX_ENTRY_BYTES) {
                    throw new \RuntimeException('xlsx too large');
                }
                $total += $st['size'];
            }
            if ($total > 4 * self::MAX_ENTRY_BYTES) {
                throw new \RuntimeException('xlsx too large');
            }
            $sheetPath = 'xl/worksheets/sheet1.xml';
            $wb = $z->getFromName('xl/workbook.xml');
            $rels = $z->getFromName('xl/_rels/workbook.xml.rels');
            if ($wb && $rels && preg_match('/<sheet\b[^>]*r:id="([^"]+)"/', $wb, $m)
                && preg_match('/<Relationship\b[^>]*Id="' . preg_quote($m[1], '/') . '"[^>]*>/', $rels, $rm) && preg_match('/Target="([^"]+)"/', $rm[0], $tm)) {
                $t = ltrim($tm[1], '/');
                $sheetPath = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
            }
            $shared = [];
            if (($ss = $z->getFromName('xl/sharedStrings.xml')) !== false) {
                $sx = simplexml_load_string($ss, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
                if ($sx) {
                    foreach ($sx->si as $si) {
                        $s = '';
                        if (isset($si->t)) {
                            $s = (string) $si->t;
                        } else {
                            foreach ($si->r as $run) {
                                $s .= (string) $run->t;
                            }
                        }
                        $shared[] = $s;
                    }
                }
            }
            $sheetXml = $z->getFromName($sheetPath);
            if ($sheetXml === false) {
                throw new \RuntimeException('sheet not found');
            }
        } finally {
            $z->close();
        }
        $rd = new \XMLReader();
        $rd->XML($sheetXml, null, LIBXML_NONET | LIBXML_COMPACT);
        $rows = [];
        $rowNo = 0;
        while ($rd->read()) {
            if ($rd->nodeType !== \XMLReader::ELEMENT || $rd->localName !== 'row') {
                continue;
            }
            $rowNo++;
            if ($rowNo > $maxRows) {
                break;
            }
            $r = $rd->getAttribute('r');
            $idx = $r !== null && ctype_digit($r) ? (int) $r : $rowNo;
            $rowNo = $idx;
            $cells = [];
            $node = simplexml_load_string($rd->readOuterXml(), \SimpleXMLElement::class, LIBXML_NONET);
            if ($node) {
                $pos = 0;
                foreach ($node->c as $c) {
                    $col = isset($c['r']) ? self::colIndex((string) $c['r']) : $pos;
                    $pos = $col + 1;
                    if ($col >= $maxCols) {
                        continue;
                    }
                    $type = (string) $c['t'];
                    if ($type === 's') {
                        $v = $shared[(int) $c->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $v = '';
                        foreach ($c->is->children() as $ch) {
                            $v .= $ch->getName() === 'r' ? (string) $ch->t : (string) $ch;
                        }
                    } elseif ($type === 'b') {
                        $v = (string) $c->v === '1' ? '1' : '0';
                    } else {
                        $v = (string) $c->v;
                        if ($type === '' && $v !== '' && stripos($v, 'e') !== false && is_numeric($v) && abs((float) $v) < 1e15) {
                            $v = rtrim(rtrim(sprintf('%.10F', (float) $v), '0'), '.');
                        }
                    }
                    $cells[$col] = $v;
                }
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $line = [];
                for ($i = 0; $i <= $max; $i++) {
                    $line[$i] = $cells[$i] ?? '';
                }
                $rows[$idx] = $line;
            }
        }
        $rd->close();
        return $rows;
    }

    /** So serial ngay cua Excel -> Y-m-d (hoac null). */
    public static function serialToDate(string $v): ?string
    {
        if (!preg_match('/^\d{1,6}(\.\d+)?$/', $v) || (float) $v < 1 || (float) $v > 2958465) {
            return null;
        }
        return gmdate('Y-m-d', (int) round(((float) $v - 25569) * 86400));
    }
}
