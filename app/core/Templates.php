<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Mail\Mail;
use App\Core\Template\Renderer;
use App\Core\Template\Sanitizer;
use App\Core\Template\TemplateException;

/**
 * Mau dung chung (com_template): quyen, phien ban, va giao dien cho module nghiep vu:
 *   Templates::options('bsn001', 'print', 'bsn001.products', $nodeId);                       // [ma => ten]
 *   Templates::render('CODE', $vars, ['module' => 'bsn001', 'node_id' => $n, 'lang' => 'vi']); // subject, html, text, css, page
 *   Templates::email('CODE', [['email'=>..,'name'=>..,'lang'=>'vi']], $vars, ['module' => 'bsn001']);
 *   Templates::notify('CODE', $userIds, $vars, ['module' => 'bsn001', 'link' => 'bsn001/products']);
 *   Templates::document('CODE', $vars, ['node_id' => $n], ['module' => 'bsn001']);
 * Khong truyen ma: render('', $vars, ['doc_type' => .., 'type' => ..]) lay mau mac dinh, don vi gan nhat roi toan he thong.
 * Module goi phai tu kiem tra quyen tren du lieu nghiep vu truoc khi truyen vao $vars.
 */
final class Templates
{
    public const TYPES = ['print', 'contract', 'report', 'email', 'notification', 'document', 'form', 'layout'];
    public const VISIBILITY = ['private', 'scope', 'all'];
    public const PAPERS = ['A4', 'A5', 'A3', 'Letter'];
    public const VAR_TYPES = ['text', 'number', 'date', 'datetime', 'money', 'list', 'bool'];
    public const MAX_BODY = 500000;

    // ------------------------------------------------------------------ quyen
    /** @return array{view:bool,edit:bool,delete:bool,publish:bool,manage:bool} */
    public static function perms(array $t, ?int $uid = null): array
    {
        $uid ??= (int) di('auth')->id();
        $none = ['view' => false, 'edit' => false, 'delete' => false, 'publish' => false, 'manage' => false];
        if (!$uid) {
            return $none;
        }
        $acl = di('acl');
        if ($acl->isSuper()) {
            return ['view' => true, 'edit' => true, 'delete' => true, 'publish' => true, 'manage' => true];
        }
        $node = $t['node_id'] === null ? null : (int) $t['node_id'];
        $owner = (int) $t['owner_id'] === $uid;
        // mau toan he thong: ghi can pham vi toan he thong
        $scoped = fn(string $p): bool => $node === null ? ($acl->can($p) && $acl->scope($p) === null) : $acl->canNode($p, $node);
        $p = $none;
        $p['manage'] = $owner || $scoped('com_template.templates.edit');
        $p['edit'] = $p['manage'];
        $p['delete'] = $owner || $scoped('com_template.templates.delete');
        $p['publish'] = $scoped('com_template.templates.approve');
        $p['view'] = $owner || $t['visibility'] === 'all'
            || ($t['visibility'] === 'scope' && ($node === null ? $acl->can('com_template.templates.view') : $acl->canNode('com_template.templates.view', $node)));
        foreach (Repo::all('SELECT * FROM com_template_shares WHERE template_id = ? AND deleted_at IS NULL', [$t['id']]) as $s) {
            if (Access::matches($s, $uid)) {
                $p['view'] = $p['view'] || (bool) $s['can_use'] || (bool) $s['can_edit'];
                $p['edit'] = $p['edit'] || (bool) $s['can_edit'];
            }
        }
        $p['view'] = $p['view'] || $p['edit'] || $p['publish'];
        return $p;
    }

    /** Dieu kien SQL (alias t) cac mau nguoi dung nhin thay; khop voi perms()['view']. @return array{0:string,1:array} */
    public static function visibleSql(int $uid): array
    {
        $acl = di('acl');
        if ($acl->isSuper()) {
            return ['1=1', []];
        }
        $or = ['t.owner_id = ?', "t.visibility = 'all'"];
        $bind = [$uid];
        if ($acl->can('com_template.templates.view')) {
            [$w, $b] = $acl->scopeSql('com_template.templates.view', 't.node_id');
            $or[] = "(t.visibility = 'scope' AND (t.node_id IS NULL OR $w))";
            $bind = array_merge($bind, $b);
        }
        foreach (['edit', 'approve'] as $a) {
            $code = "com_template.templates.$a";
            if ($acl->can($code)) {
                [$w, $b] = $acl->scopeSql($code, 't.node_id');
                $or[] = "($w)";
                $bind = array_merge($bind, $b);
            }
        }
        [$ex, $b] = Access::aclExists('com_template_shares', 'template_id', 't', $uid, 'a.deleted_at IS NULL AND (a.can_use = 1 OR a.can_edit = 1)');
        $or[] = $ex;
        return ['(' . implode(' OR ', $or) . ')', array_merge($bind, $b)];
    }

    // ------------------------------------------------------------------ phien ban & noi dung
    public static function draft(int $templateId): ?array
    {
        return Repo::one("SELECT * FROM com_template_versions WHERE template_id = ? AND status = 'draft' AND deleted_at IS NULL ORDER BY version_no DESC LIMIT 1", [$templateId]);
    }

    /** @return array<string,array> ma ngon ngu => dong noi dung */
    public static function contents(int $versionId): array
    {
        return array_column(Repo::all('SELECT * FROM com_template_contents WHERE version_id = ? AND deleted_at IS NULL ORDER BY id', [$versionId]), null, 'lang_code');
    }

    /**
     * Ghi noi dung ban nhap (tao ban nhap moi neu chua co). Noi dung duoc loc truoc khi luu.
     * @param array<string,array{subject:string,body:string,css:string}> $contents
     */
    public static function saveDraft(int $templateId, array $contents, array $variables, ?string $note): int
    {
        return Repo::tx(function () use ($templateId, $contents, $variables, $note): int {
            Repo::one('SELECT id FROM com_template_templates WHERE id = ? FOR UPDATE', [$templateId]);
            $data = ['variables' => $variables ? json_encode($variables, JSON_UNESCAPED_UNICODE) : null, 'change_note' => $note ? mb_substr($note, 0, 500) : null];
            $d = self::draft($templateId);
            if ($d) {
                $vid = (int) $d['id'];
                Repo::update('com_template_versions', $vid, $data);
            } else {
                $no = (int) Repo::val('SELECT COALESCE(MAX(version_no), 0) FROM com_template_versions WHERE template_id = ?', [$templateId]) + 1;
                $vid = Repo::insert('com_template_versions', $data + ['template_id' => $templateId, 'version_no' => $no, 'status' => 'draft']);
            }
            $have = array_column(Repo::all('SELECT id, lang_code, deleted_at FROM com_template_contents WHERE version_id = ?', [$vid]), null, 'lang_code');
            foreach ($contents as $code => $c) {
                $subject = mb_substr(Mail::clean((string) $c['subject']), 0, 300);
                $body = Sanitizer::html((string) $c['body']);
                $css = Sanitizer::css((string) $c['css']);
                $old = $have[$code] ?? null;
                if ($subject === '' && $body === '' && $css === '') {
                    if ($old && $old['deleted_at'] === null) {
                        Repo::softDelete('com_template_contents', $old['id']);
                    }
                    continue;
                }
                $row = ['subject' => $subject ?: null, 'body' => $body, 'css' => $css ?: null];
                if ($old) {
                    Repo::update('com_template_contents', $old['id'], $row + ['deleted_at' => null, 'deleted_by' => null]);
                } else {
                    Repo::insert('com_template_contents', $row + ['version_id' => $vid, 'lang_code' => $code]);
                }
            }
            return $vid;
        });
    }

    /** Phat hanh ban nhap: ban dang phat hanh chuyen 'archived'. */
    public static function publish(int $templateId): void
    {
        Repo::tx(function () use ($templateId) {
            Repo::one('SELECT id FROM com_template_templates WHERE id = ? FOR UPDATE', [$templateId]);
            $d = self::draft($templateId);
            if (!$d) {
                throw new TemplateException(t('tpl.err.no_draft'));
            }
            if (!array_filter(self::contents((int) $d['id']), fn($c) => trim((string) $c['body']) !== '')) {
                throw new TemplateException(t('tpl.err.need_content'));
            }
            foreach (Repo::all("SELECT id FROM com_template_versions WHERE template_id = ? AND status = 'published' AND deleted_at IS NULL", [$templateId]) as $v) {
                Repo::update('com_template_versions', $v['id'], ['status' => 'archived']);
            }
            Repo::update('com_template_versions', $d['id'], ['status' => 'published', 'published_at' => Repo::now(), 'published_by' => Repo::uid()]);
            Repo::update('com_template_templates', $templateId, ['current_version_id' => (int) $d['id']]);
        });
    }

    /** Khoi phuc phien ban cu = chep noi dung vao ban nhap (ghi de ban nhap dang co). */
    public static function restoreVersion(int $templateId, int $versionId): int
    {
        $v = Repo::one('SELECT * FROM com_template_versions WHERE id = ? AND template_id = ? AND deleted_at IS NULL', [$versionId, $templateId]);
        if (!$v) {
            throw new TemplateException(t('msg.not_found'));
        }
        $contents = [];
        $draft = self::draft($templateId);
        foreach ($draft ? self::contents((int) $draft['id']) : [] as $code => $c) {
            $contents[$code] = ['subject' => '', 'body' => '', 'css' => ''];
        }
        foreach (self::contents($versionId) as $code => $c) {
            $contents[$code] = ['subject' => (string) $c['subject'], 'body' => (string) $c['body'], 'css' => (string) $c['css']];
        }
        return self::saveDraft($templateId, $contents, self::variables($v), t('tpl.restored_from', ['n' => (string) $v['version_no']]));
    }

    // ------------------------------------------------------------------ bien
    /** @return array<int,array{name:string,label:string,type:string,required:int,sample:string}> */
    public static function variables(?array $version): array
    {
        $v = json_decode((string) ($version['variables'] ?? ''), true);
        return is_array($v) ? $v : [];
    }

    /** Moi dong: ten|nhan|kieu|bat_buoc(0/1)|gia_tri_mau (mau cua kieu list la JSON). @return array{0:array,1:?string} */
    public static function parseVariables(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $p = array_map('trim', explode('|', $line, 5)) + [1 => '', 2 => 'text', 3 => '0', 4 => ''];
            $type = $p[2] ?: 'text';
            if (!preg_match('/^[A-Za-z0-9_.]{1,60}$/', $p[0]) || !in_array($type, self::VAR_TYPES, true) || ($type === 'list' && $p[4] !== '' && !is_array(json_decode($p[4], true)))) {
                return [[], mb_substr($line, 0, 80)];
            }
            $out[$p[0]] = ['name' => $p[0], 'label' => mb_substr($p[1], 0, 100), 'type' => $type, 'required' => $p[3] === '1' ? 1 : 0, 'sample' => mb_substr($p[4], 0, 4000)];
        }
        return [array_values($out), null];
    }

    public static function variablesText(array $vars): string
    {
        return implode("\n", array_map(fn($v) => implode('|', [$v['name'], $v['label'], $v['type'], $v['required'], $v['sample']]), $vars));
    }

    /** Gia tri mau cua cac bien, dang mang long nhau (cho man xem truoc). */
    public static function sample(array $defs): array
    {
        $out = [];
        foreach ($defs as $d) {
            $val = $d['type'] === 'list' ? (json_decode((string) $d['sample'], true) ?: []) : (string) $d['sample'];
            $ref = &$out;
            foreach (explode('.', $d['name']) as $k) {
                if (!is_array($ref)) {
                    $ref = [];
                }
                $ref = &$ref[$k];
            }
            $ref = $val;
            unset($ref);
        }
        return $out;
    }

    // ------------------------------------------------------------------ render
    /** Dong sys_lang_languages theo ma; khong co thi ngon ngu mac dinh. */
    public static function language(?string $code): array
    {
        foreach (di('lang')->languages() as $l) {
            if ($l['code'] === $code) {
                return $l;
            }
        }
        return di('lang')->defaultLanguage() ?? di('lang')->current();
    }

    private static function pick(array $contents, string $lang): ?array
    {
        $def = (string) (di('lang')->defaultLanguage()['code'] ?? 'vi');
        foreach ([$lang, $def] as $code) {
            if (isset($contents[$code]) && trim((string) $contents[$code]['body']) !== '') {
                return $contents[$code];
            }
        }
        foreach ($contents as $c) {
            if (trim((string) $c['body']) !== '') {
                return $c;
            }
        }
        return null;
    }

    private static function builtins(?int $nodeId): array
    {
        $user = di('auth')->user();
        $company = $node = null;
        if (!$nodeId && $user) { // mau toan he thong: lay don vi chinh cua nguoi dang thao tac
            $nodeId = (int) Repo::val('SELECT node_id FROM sys_user_nodes WHERE user_id = ? ORDER BY is_primary DESC, node_id LIMIT 1', [$user['id']]) ?: null;
        }
        if ($nodeId) {
            $node = Repo::one('SELECT name, code, path FROM sys_org_nodes WHERE id = ?', [$nodeId]);
            $root = (int) (explode('/', trim((string) ($node['path'] ?? ''), '/'))[0] ?? 0);
            $company = $root ? Repo::one('SELECT name, code FROM sys_org_nodes WHERE id = ?', [$root]) : null;
        }
        return [
            'company' => ['name' => $company['name'] ?? '', 'code' => $company['code'] ?? ''],
            'node' => ['name' => $node['name'] ?? '', 'code' => $node['code'] ?? ''],
            'user' => ['name' => (string) ($user['full_name'] ?? ''), 'email' => (string) ($user['email'] ?? '')],
            'today' => date('Y-m-d'), 'now' => date('Y-m-d H:i'), 'app_url' => Mail::appUrl(),
        ];
    }

    /**
     * Dung mot phien ban cu the (khong kiem tra quyen; dung cho xem truoc va sau khi resolve()).
     * @return array{subject:string,html:string,text:string,css:string,lang:string,version:int,template_id:int,page:string}
     */
    public static function build(array $t, array $version, array $vars, ?string $lang = null, ?int $nodeId = null): array
    {
        $l = self::language($lang);
        $c = self::pick(self::contents((int) $version['id']), (string) $l['code']);
        if (!$c) {
            throw new TemplateException(t('tpl.err.need_content'));
        }
        $all = $vars + self::builtins($nodeId ?? ($t['node_id'] === null ? null : (int) $t['node_id']));
        $subject = Mail::clean(Renderer::render((string) ($c['subject'] ?: $t['name']), $all, false, $l));
        $html = Sanitizer::html(Renderer::render((string) $c['body'], $all, true, $l));
        $css = Sanitizer::css((string) $c['css']);
        if ($t['layout_id']) {
            $lay = Repo::one("SELECT v.id FROM com_template_templates x JOIN com_template_versions v ON v.id = x.current_version_id AND v.deleted_at IS NULL
                               WHERE x.id = ? AND x.type = 'layout' AND x.status = 'active' AND x.deleted_at IS NULL", [$t['layout_id']]);
            $lc = $lay ? self::pick(self::contents((int) $lay['id']), (string) $l['code']) : null;
            if ($lc) {
                $html = Sanitizer::html(Renderer::render((string) $lc['body'], ['title' => $subject] + $all, true, $l, $html));
                $css = trim(Sanitizer::css((string) $lc['css']) . "\n" . $css);
            }
        }
        $out = ['subject' => mb_substr($subject, 0, 300), 'html' => $html, 'text' => Mail::htmlToText($html), 'css' => $css, 'lang' => (string) $c['lang_code'],
            'version' => (int) $version['version_no'], 'template_id' => (int) $t['id']];
        $out['page'] = self::page($t, $out);
        return $out;
    }

    /** Trang HTML hoan chinh (in / xuat). CSP chan script va tai nguyen ben ngoai ca khi mo tep tai ve. */
    public static function page(array $t, array $r): string
    {
        $size = in_array($t['paper'], self::PAPERS, true) ? $t['paper'] : 'A4';
        $orient = $t['orientation'] === 'landscape' ? 'landscape' : 'portrait';
        $m = max(0, min(50, (int) $t['margin_mm']));
        return "<!doctype html>\n<html lang=\"" . e($r['lang']) . "\"><head><meta charset=\"utf-8\">"
            . '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src \'self\' data:">'
            . '<title>' . e($r['subject']) . '</title><style>'
            . "@page { size: $size $orient; margin: {$m}mm; } body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12pt; color: #000; margin: 0; }"
            . " table { border-collapse: collapse; } img { max-width: 100%; } @media screen { body { padding: {$m}mm; background: #fff; } }\n"
            . $r['css'] . '</style></head><body>' . $r['html'] . '</body></html>';
    }

    // ------------------------------------------------------------------ module nghiep vu
    /** Module $module duoc dung mau: mau chung (khong co module), module so huu, hoac duoc chia se. */
    public static function allowedFor(array $t, string $module): bool
    {
        return $t['module'] === null || $t['module'] === $module
            || (bool) Repo::val('SELECT COUNT(*) FROM com_template_modules WHERE template_id = ? AND module = ? AND deleted_at IS NULL', [$t['id'], $module]);
    }

    /** Mau toan he thong dung duoc moi noi; mau cua don vi chi dung cho don vi do va don vi con. */
    private static function nodeDepth(array $t, ?int $nodeId): ?int
    {
        if ($t['node_id'] === null) {
            return 0;
        }
        $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$nodeId]) : '';
        $ids = array_map('intval', explode('/', trim($path, '/')));
        $i = array_search((int) $t['node_id'], $ids, true);
        return $i === false ? null : $i + 1;
    }

    /** Mau da phat hanh ma module duoc dung, xep uu tien (don vi gan nhat, mac dinh, ma). */
    private static function candidates(string $where, array $bind, string $module, ?int $nodeId): array
    {
        $rows = Repo::all("SELECT t.* FROM com_template_templates t WHERE t.status = 'active' AND t.deleted_at IS NULL AND t.current_version_id IS NOT NULL AND $where", $bind);
        $out = [];
        foreach ($rows as $t) {
            $depth = self::nodeDepth($t, $nodeId);
            if ($depth !== null && self::allowedFor($t, $module)) {
                $t['_depth'] = $depth;
                $out[] = $t;
            }
        }
        usort($out, fn($a, $b) => [$b['_depth'], $b['is_default'], $a['code']] <=> [$a['_depth'], $a['is_default'], $b['code']]);
        return $out;
    }

    /** @return array<string,string> ma => ten */
    public static function options(string $module, string $type, ?string $docType = null, ?int $nodeId = null): array
    {
        $where = 't.type = ?';
        $bind = [$type];
        if ($docType !== null) {
            $where .= ' AND (t.doc_type = ? OR t.doc_type IS NULL)';
            $bind[] = $docType;
        }
        return array_column(self::candidates($where, $bind, $module, $nodeId), 'name', 'code');
    }

    /** @param array{module?:string,node_id?:?int,doc_type?:string,type?:string} $opt */
    public static function resolve(string $code, array $opt): array
    {
        $module = (string) ($opt['module'] ?? '');
        if ($module === '') {
            throw new TemplateException('module required');
        }
        if ($code !== '') {
            [$where, $bind] = ['t.code = ?', [$code]];
        } elseif (!empty($opt['doc_type']) && !empty($opt['type'])) {
            [$where, $bind] = ['t.doc_type = ? AND t.type = ? AND t.is_default = 1', [$opt['doc_type'], $opt['type']]];
        } else {
            throw new TemplateException('code or doc_type + type required');
        }
        $list = self::candidates($where, $bind, $module, isset($opt['node_id']) ? (int) $opt['node_id'] : null);
        if (!$list) {
            throw new TemplateException(t('tpl.err.unavailable', ['code' => $code !== '' ? $code : (string) $opt['doc_type']]));
        }
        return $list[0];
    }

    private static function current(array $t): array
    {
        $v = Repo::one("SELECT * FROM com_template_versions WHERE id = ? AND status = 'published' AND deleted_at IS NULL", [$t['current_version_id']]);
        if (!$v) {
            throw new TemplateException(t('tpl.err.unavailable', ['code' => $t['code']]));
        }
        return $v;
    }

    private static function renderTemplate(array $t, array $vars, ?string $lang, ?int $nodeId): array
    {
        $v = self::current($t);
        foreach (self::variables($v) as $d) {
            if ($d['required']) {
                $x = $vars;
                foreach (explode('.', $d['name']) as $k) {
                    $x = is_array($x) ? ($x[$k] ?? null) : null;
                }
                if ($x === null || $x === '' || $x === []) {
                    throw new TemplateException(t('tpl.err.missing_var', ['name' => $d['name']]));
                }
            }
        }
        return self::build($t, $v, $vars, $lang, $nodeId);
    }

    /** @param array{module:string,node_id?:?int,lang?:?string,doc_type?:string,type?:string} $opt */
    public static function render(string $code, array $vars, array $opt): array
    {
        $t = self::resolve($code, $opt);
        return self::renderTemplate($t, $vars, $opt['lang'] ?? di('lang')->code(), isset($opt['node_id']) ? (int) $opt['node_id'] : null);
    }

    /**
     * Gui email theo mau qua hang doi sys_email, moi nguoi nhan theo ngon ngu cua minh.
     * @param array<int,array{email:string,name?:string,user_id?:int,lang?:string}> $to
     * @return int[] id email da vao hang doi
     */
    public static function email(string $code, array $to, array $vars, array $opt): array
    {
        $t = self::resolve($code, $opt);
        $ids = [];
        foreach ($to as $r) {
            $x = self::renderTemplate($t, $vars + ['name' => $r['name'] ?? '', 'email' => $r['email']], $r['lang'] ?? null, isset($opt['node_id']) ? (int) $opt['node_id'] : null);
            $id = Mail::enqueue([
                'to_email' => $r['email'], 'to_name' => $r['name'] ?? null, 'user_id' => $r['user_id'] ?? null, 'subject' => $x['subject'],
                'body_html' => ($x['css'] !== '' ? '<style>' . $x['css'] . '</style>' : '') . $x['html'], 'body_text' => $x['text'], 'lang_code' => $x['lang'],
                'source' => $opt['module'], 'ref_type' => $opt['ref_type'] ?? null, 'ref_id' => $opt['ref_id'] ?? null, 'send_after' => $opt['send_after'] ?? null,
            ]);
            if ($id) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /** Thong bao (com_notification) theo mau, moi nhom nguoi nhan cung ngon ngu mot thong bao. @return int[] id thong bao */
    public static function notify(string $code, array $userIds, array $vars, array $opt): array
    {
        $t = self::resolve($code, $opt);
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (!$userIds) {
            return [];
        }
        [$ph, $b] = Repo::in($userIds);
        $groups = [];
        foreach (Repo::all("SELECT u.id, l.code AS lang FROM sys_user_users u LEFT JOIN sys_lang_languages l ON l.id = u.language_id WHERE u.id IN ($ph)", $b) as $u) {
            $groups[(string) $u['lang']][] = (int) $u['id'];
        }
        $ids = [];
        foreach ($groups as $lang => $uids) {
            $x = self::renderTemplate($t, $vars, $lang ?: null, isset($opt['node_id']) ? (int) $opt['node_id'] : null);
            $id = Notify::toUsers($uids, ['title' => $x['subject'], 'body' => $x['text'], 'category' => $opt['category'] ?? 'business', 'level' => $opt['level'] ?? 'info',
                'link' => $opt['link'] ?? null, 'source' => $opt['module'], 'ref_type' => $opt['ref_type'] ?? null, 'ref_id' => $opt['ref_id'] ?? null]);
            if ($id) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Tao tai lieu (com_document) tu mau; noi dung tai lieu la van ban thuong. Module goi phai kiem tra quyen com_document.documents.add tren node.
     * @param array{node_id:int,title?:string,category_id?:?int,confidentiality?:string} $doc
     */
    public static function document(string $code, array $vars, array $doc, array $opt): int
    {
        $x = self::render($code, $vars, $opt + ['node_id' => $doc['node_id']]);
        return Documents::create($doc + ['title' => mb_substr($x['subject'], 0, 250), 'confidentiality' => 'internal', 'body' => $x['text']]);
    }
}
