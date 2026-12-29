<?php
declare(strict_types=1);

namespace App\Core\Template;

/**
 * Loc HTML/CSS cua mau theo danh sach trang. Goi ca khi luu va SAU khi thay bien.
 * Dung DOMDocument (libxml) vi khong "day" chu nam giua <tr> ra ngoai bang, giu duoc {{#each}} quanh dong.
 */
final class Sanitizer
{
    private const TAGS = ['a', 'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'center', 'cite', 'code', 'col', 'colgroup', 'dd', 'del', 'div', 'dl', 'dt', 'em',
        'figcaption', 'figure', 'font', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'img', 'ins', 'li', 'main', 'mark', 'nav', 'ol', 'p', 'pre', 'q', 's', 'section',
        'small', 'span', 'strike', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul'];
    /** The bi bo ca noi dung (the la khac chi bo vo, giu chu). */
    private const DROP = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button', 'select', 'option', 'textarea', 'noscript', 'template',
        'svg', 'math', 'link', 'meta', 'base', 'title', 'xmp', 'plaintext', 'noembed', 'noframes'];
    private const ATTRS = ['class', 'style', 'title', 'align', 'valign', 'width', 'height', 'colspan', 'rowspan', 'border', 'cellpadding', 'cellspacing', 'bgcolor', 'color', 'face', 'size',
        'href', 'src', 'alt', 'dir', 'lang'];

    public static function html(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        // libxml ma hoa {{..}} trong href/src: tam thay bang dau giu cho (chi ky tu cua cu phap bien, khong chua the HTML)
        $keep = [];
        $mark = 'tpl' . bin2hex(random_bytes(6));
        $html = (string) preg_replace_callback('~\{\{[A-Za-z0-9_.#/|:\s]*\}\}~', function ($m) use (&$keep, $mark) {
            $k = $mark . count($keep) . 'z';
            $keep[$k] = $m[0];
            return $k;
        }, str_replace("\0", '', mb_scrub($html, 'UTF-8')));

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><html><body><div>' . $html . '</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }
        // bo vo <div> da them (phan tu dau tien cua body)
        $wrap = $body->firstChild;
        if ($wrap instanceof \DOMElement) {
            while ($wrap->firstChild) {
                $body->insertBefore($wrap->firstChild, $wrap);
            }
            $body->removeChild($wrap);
        }
        self::clean($body);
        $out = '';
        foreach ($body->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }
        return strtr(trim($out), $keep);
    }

    private static function clean(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $c) {
            if ($c instanceof \DOMText) {
                continue;
            }
            if (!$c instanceof \DOMElement) { // chu thich, CDATA, PI
                $node->removeChild($c);
                continue;
            }
            $tag = strtolower($c->nodeName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($c);
                continue;
            }
            self::clean($c);
            if (!in_array($tag, self::TAGS, true)) {
                while ($c->firstChild) {
                    $node->insertBefore($c->firstChild, $c);
                }
                $node->removeChild($c);
                continue;
            }
            foreach (iterator_to_array($c->attributes) as $a) {
                $name = strtolower($a->nodeName);
                $ok = in_array($name, self::ATTRS, true);
                if ($ok && $name === 'href') {
                    $ok = $tag === 'a' && self::safeUrl($a->value, false);
                } elseif ($ok && $name === 'src') {
                    $ok = $tag === 'img' && self::safeUrl($a->value, true);
                } elseif ($ok && $name === 'style') {
                    $c->setAttribute('style', self::css($a->value));
                }
                if (!$ok) {
                    $c->removeAttributeNode($a);
                }
            }
        }
    }

    /** Lien ket: http(s)/mailto/tel/tuong doi. Anh: data:image hoac duong dan noi bo (khong goi ra ngoai). */
    private static function safeUrl(string $url, bool $image): bool
    {
        $u = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $url);
        if ($image) {
            if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=]*$#i', $u)) {
                return true;
            }
            return !preg_match('#^([a-z][a-z0-9+.\-]*:|[/\\\\]{2})#i', $u) && !str_contains($u, '\\');
        }
        return !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $u) || (bool) preg_match('#^(https?|mailto|tel):#i', $u);
    }

    /** CSS: bo chu thich, ky tu thoat, va moi cu phap tai tai nguyen ngoai / chay ma. */
    public static function css(string $css): string
    {
        $css = (string) preg_replace('#/\*.*?(\*/|$)#s', ' ', str_replace("\0", '', mb_scrub($css, 'UTF-8')));
        $css = str_replace(['\\', '<'], '', $css);
        return trim((string) preg_replace('/(url|expression|image-set|image|cross-fade|element)\s*\(|@import|@charset|@namespace|@font-face|javascript\s*:|vbscript\s*:|behavior\s*:|-moz-binding/i', 'blocked', $css));
    }
}
