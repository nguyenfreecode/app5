<?php
declare(strict_types=1);

namespace App\Core\Template;

/**
 * Thay bien trong mau (com_template). Khong eval/include: noi dung mau chi duoc hieu theo cu phap
 *   {{ten.con}}  {{tong|money}}  {{#each dong}}..{{/each}}  {{#if co}}..{{else}}..{{/if}}  {{content}} (khung layout)
 * Trong {{#each}}: truong cua dong hien tai, {{this}}, {{index}}. Che do 'html' luon ma hoa gia tri (khong co chen HTML tho).
 */
final class Renderer
{
    public const FILTERS = ['date', 'datetime', 'number', 'money', 'upper', 'lower', 'nl2br'];
    private const MAX_DEPTH = 6;
    private const MAX_LOOP = 1000;
    private const MAX_OUTPUT = 2000000;

    private int $size = 0;

    /** @param array $lang dong sys_lang_languages dung de dinh dang ngay/so/tien */
    private function __construct(private bool $html, private array $lang, private ?string $slot)
    {
    }

    /** @param ?string $slot noi dung (da render) chen vao {{content}} cua khung layout */
    public static function render(string $tpl, array $vars, bool $html, array $lang, ?string $slot = null): string
    {
        $r = new self($html, $lang, $slot);
        return $r->walk(self::parse($tpl), [$vars]);
    }

    /** Loi cu phap (khoi khong dong/dong sai, long qua sau) hoac null. */
    public static function check(string $tpl): ?string
    {
        try {
            self::parse($tpl);
            return null;
        } catch (TemplateException $e) {
            return $e->getMessage();
        }
    }

    /** @return array cay [['text',s] | ['var',path,filter] | ['each',path,con] | ['if',path,con,nguoc_lai]] */
    private static function parse(string $tpl): array
    {
        $parts = preg_split('/\{\{((?:(?!\{\{|\}\}).)*)\}\}/s', $tpl, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new TemplateException('syntax');
        }
        $stack = [['root', '', [], null]]; // [loai, path, con, nhanh else]
        foreach ($parts as $i => $p) {
            $top = count($stack) - 1;
            $node = null;
            if ($i % 2 === 0) {
                if ($p === '') {
                    continue;
                }
                $node = ['text', $p];
            } else {
                $tag = trim($p);
                if (preg_match('/^#(each|if)\s+([A-Za-z0-9_.]+)$/', $tag, $m)) {
                    if (count($stack) > self::MAX_DEPTH) {
                        throw new TemplateException('depth');
                    }
                    $stack[] = [$m[1], $m[2], [], null];
                    continue;
                }
                if ($tag === 'else') {
                    if ($stack[$top][0] !== 'if' || $stack[$top][3] !== null) {
                        throw new TemplateException('{{else}}');
                    }
                    $stack[$top][3] = [];
                    continue;
                }
                if ($tag === '/each' || $tag === '/if') {
                    if ($stack[$top][0] !== substr($tag, 1)) {
                        throw new TemplateException('{{' . $tag . '}}');
                    }
                    [$type, $path, $kids, $else] = array_pop($stack);
                    $node = [$type, $path, $kids, $else ?? []];
                    $top--;
                } elseif (preg_match('/^([A-Za-z0-9_.]+)\s*(?:\|\s*([a-z0-9_]+)(?::(\d))?)?$/', $tag, $m)) {
                    if (isset($m[2]) && $m[2] !== '' && !in_array($m[2], self::FILTERS, true)) {
                        throw new TemplateException('|' . $m[2]);
                    }
                    $node = ['var', $m[1], $m[2] ?? '', isset($m[3]) ? (int) $m[3] : null];
                } else {
                    throw new TemplateException('{{' . mb_substr($tag, 0, 40) . '}}');
                }
            }
            if ($stack[$top][3] !== null) {
                $stack[$top][3][] = $node;
            } else {
                $stack[$top][2][] = $node;
            }
        }
        if (count($stack) !== 1) {
            throw new TemplateException('{{/' . $stack[count($stack) - 1][0] . '}}');
        }
        return $stack[0][2];
    }

    private function walk(array $nodes, array $scopes): string
    {
        $out = '';
        foreach ($nodes as $n) {
            if ($n[0] === 'text') {
                $s = $n[1];
            } elseif ($n[0] === 'var') {
                $s = ($n[1] === 'content' && $this->slot !== null) ? $this->slot : $this->value($this->lookup($n[1], $scopes), $n[2], $n[3]);
            } elseif ($n[0] === 'if') {
                $v = $this->lookup($n[1], $scopes);
                $s = $this->walk(($v !== null && $v !== '' && $v !== false && $v !== 0 && $v !== '0' && $v !== []) ? $n[2] : $n[3], $scopes);
            } else {
                $s = '';
                $list = $this->lookup($n[1], $scopes);
                $i = 0;
                foreach (is_array($list) ? $list : [] as $item) {
                    if (++$i > self::MAX_LOOP) {
                        break;
                    }
                    $scope = (is_array($item) ? $item : []) + ['this' => is_array($item) ? '' : $item, 'index' => $i];
                    $s .= $this->walk($n[2], array_merge([$scope], $scopes));
                }
            }
            $this->size += $n[0] === 'if' || $n[0] === 'each' ? 0 : strlen($s);
            if ($this->size > self::MAX_OUTPUT) {
                throw new TemplateException('size');
            }
            $out .= $s;
        }
        return $out;
    }

    /** Chi doc mang (khong truy cap thuoc tinh/phuong thuc doi tuong). */
    private function lookup(string $path, array $scopes)
    {
        $keys = explode('.', $path);
        foreach ($scopes as $scope) {
            if (array_key_exists($path, $scope)) {
                return $scope[$path];
            }
            if (!array_key_exists($keys[0], $scope)) {
                continue;
            }
            $v = $scope;
            foreach ($keys as $k) {
                if (!is_array($v) || !array_key_exists($k, $v)) {
                    return null;
                }
                $v = $v[$k];
            }
            return $v;
        }
        return null;
    }

    private function value($v, string $filter, ?int $arg): string
    {
        if ($v === null || is_array($v) || (is_object($v) && !($v instanceof \Stringable))) {
            return '';
        }
        $s = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
        if ($s !== '') {
            $s = match ($filter) {
                'date', 'datetime' => ($t = strtotime($s)) === false ? $s : date((string) $this->lang[$filter === 'date' ? 'date_format' : 'datetime_format'], $t),
                'number' => is_numeric($s) ? $this->number((float) $s, $arg ?? (floor((float) $s) == (float) $s ? 0 : 2)) : $s,
                'money' => is_numeric($s) ? $this->money((float) $s, $arg) : $s,
                'upper' => mb_strtoupper($s),
                'lower' => mb_strtolower($s),
                default => $s,
            };
        }
        if (!$this->html) {
            return $s;
        }
        $s = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // gia tri khong duoc tro thanh cu phap mau khi noi dung da render duoc xu ly tiep
        $s = str_replace(['{', '}'], ['&#123;', '&#125;'], $s);
        return $filter === 'nl2br' ? nl2br($s, false) : $s;
    }

    private function number(float $v, int $dec): string
    {
        return number_format($v, $dec, (string) $this->lang['decimal_sep'], (string) $this->lang['thousand_sep']);
    }

    private function money(float $v, ?int $dec): string
    {
        $n = $this->number($v, $dec ?? (int) $this->lang['currency_decimals']);
        $sym = (string) $this->lang['currency_symbol'];
        return $this->lang['currency_position'] === 'before' ? $sym . $n : $n . ' ' . $sym;
    }
}
