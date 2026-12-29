<?php
declare(strict_types=1);

namespace App\Modules\Com_template\Controllers;

use App\Core\Access;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Template\Renderer;
use App\Core\Template\Sanitizer;
use App\Core\Template\TemplateException;
use App\Core\Templates;

/**
 * Quan ly mau (com_template): mau bieu, mau in, hop dong, bao cao, email, thong bao, tai lieu, khung bo cuc.
 * Quyen thao tac theo RBAC com_template.templates.*; quyen tren tung mau tinh bang Templates::perms (don vi, chu so huu, chia se).
 */
class TemplatesController extends BaseController
{
    protected string $permFunc = 'templates';
    protected array $actionPerm = ['publish' => 'approve', 'restoreversion' => 'edit', 'discard' => 'edit', 'share' => 'edit', 'unshare' => 'edit',
        'copy' => 'add', 'importmail' => 'add', 'preview' => 'view', 'export' => 'view'];
    protected array $postOnly = ['publish', 'restoreversion', 'discard', 'importmail'];

    private function me(): int
    {
        return (int) di('auth')->id();
    }

    private function home(?string $msg = null, string $type = 'danger', string $to = 'com_template/templates')
    {
        if ($msg !== null) {
            $this->flash($type, $msg);
        }
        return $this->redirect($to);
    }

    /** Mau + quyen; null neu khong co quyen $need. */
    private function load($id, string $need = 'view', bool $withDeleted = false): ?array
    {
        $t = Repo::find('com_template_templates', (int) $id, $withDeleted);
        if (!$t) {
            return null;
        }
        $p = Templates::perms($t, $this->me());
        if (!$p[$need]) {
            return null;
        }
        $t['_p'] = $p;
        return $t;
    }

    private function posted(string $need, bool $withDeleted = false): ?array
    {
        return $this->request->isPost() ? $this->load($this->request->getPost('id', 'int', 0), $need, $withDeleted) : null;
    }

    private function langs(): array
    {
        return array_values(di('lang')->languages());
    }

    private function moduleOptions(): array
    {
        $o = [];
        foreach (di('menu') as $k => $m) {
            if (preg_match('/^(bsn|com|sys)(\d{3}|_[a-z]+)$/', $k)) {
                $o[$k] = strtoupper($k) . ' · ' . t($m['label']);
            }
        }
        ksort($o);
        return $o;
    }

    /** Quyen gan mau vao don vi $node (null = toan he thong). */
    private function nodeAllowed(string $perm, ?int $node): bool
    {
        $acl = di('acl');
        if ($node === null) {
            return $acl->can($perm) && $acl->scope($perm) === null;
        }
        return $acl->canNode($perm, $node) && (bool) Repo::val('SELECT COUNT(*) FROM sys_org_nodes WHERE id = ? AND deleted_at IS NULL', [$node]);
    }

    private function nodeOptions(string $perm, ?array $old): array
    {
        [$sw, $sb] = di('acl')->scopeSql($perm, 'n.id');
        if ($old && $old['node_id']) {
            $sw = "($sw OR n.id = ?)";
            $sb[] = $old['node_id'];
        }
        $o = [];
        if (($old && $old['node_id'] === null) || $this->nodeAllowed($perm, null)) {
            $o[''] = t('tpl.system_wide');
        }
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb) as $n) {
            $o[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return $o;
    }

    // ------------------------------------------------------------------ danh sach
    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0) && can('com_template.templates.delete');
        [$vw, $vb] = Templates::visibleSql($this->me());
        $where = [$vw, $trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = $vb;
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        if ($q !== '') {
            $l = '%' . Repo::likeEscape($q) . '%';
            $where[] = '(t.code LIKE ? OR t.name LIKE ? OR t.category LIKE ? OR t.doc_type LIKE ?)';
            array_push($bind, $l, $l, $l, $l);
        }
        $type = (string) $this->request->getQuery('type', 'string', '');
        if (in_array($type, Templates::TYPES, true)) {
            $where[] = 't.type = ?';
            $bind[] = $type;
        }
        $mod = (string) $this->request->getQuery('module', 'string', '');
        if (preg_match('/^[a-z]{3}(\d{3}|_[a-z]+)$/', $mod)) {
            $where[] = '(t.module = ? OR EXISTS (SELECT 1 FROM com_template_modules m WHERE m.template_id = t.id AND m.module = ? AND m.deleted_at IS NULL))';
            array_push($bind, $mod, $mod);
        }
        $pg = Repo::page("t.*, u.username AS owner_name, n.code AS node_code,
                (SELECT v.version_no FROM com_template_versions v WHERE v.id = t.current_version_id) AS pub_no,
                (SELECT COUNT(*) FROM com_template_versions v WHERE v.template_id = t.id AND v.status = 'draft' AND v.deleted_at IS NULL) AS drafts,
                (SELECT GROUP_CONCAT(DISTINCT c.lang_code ORDER BY c.lang_code SEPARATOR ', ') FROM com_template_versions v JOIN com_template_contents c ON c.version_id = v.id AND c.deleted_at IS NULL
                  WHERE v.template_id = t.id AND v.deleted_at IS NULL AND (v.id = t.current_version_id OR v.status = 'draft')) AS langs",
            'com_template_templates t LEFT JOIN sys_user_users u ON u.id = t.owner_id LEFT JOIN sys_org_nodes n ON n.id = t.node_id', $where, $bind, 't.type, t.code', $this->page());
        foreach ($pg['rows'] as &$r) {
            $r['_p'] = Templates::perms($r, $this->me());
        }
        unset($r);
        $mail = [];
        if (!$trash && can('sys_email.templates.view') && $this->nodeAllowed('com_template.templates.add', null)) {
            $mail = Repo::all('SELECT id, code, name FROM sys_email_templates WHERE deleted_at IS NULL ORDER BY code');
        }
        $this->render('com_template/templates/index', ['title' => t('menu.tpl_templates'), 'pg' => $pg, 'q' => $q, 'type' => $type, 'mod' => $mod, 'trash' => $trash,
            'modules' => $this->moduleOptions(), 'mail' => $mail]);
    }

    // ------------------------------------------------------------------ soan thao
    /** Phien ban dang soan: ban nhap, neu khong thi ban phat hanh, neu khong thi ban moi nhat. */
    private function working(array $t): ?array
    {
        return Templates::draft((int) $t['id'])
            ?? Repo::one('SELECT * FROM com_template_versions WHERE template_id = ? AND deleted_at IS NULL ORDER BY (id = ?) DESC, version_no DESC LIMIT 1', [$t['id'], (int) $t['current_version_id']]);
    }

    private function form(?array $old, array $v, array $contents, string $varsText, array $modules, ?string $error = null): void
    {
        $perm = $old ? 'com_template.templates.edit' : 'com_template.templates.add';
        $layouts = [];
        [$vw, $vb] = Templates::visibleSql($this->me());
        foreach (Repo::all("SELECT t.id, t.code, t.name FROM com_template_templates t WHERE t.type = 'layout' AND t.deleted_at IS NULL AND t.status = 'active' AND $vw ORDER BY t.code", $vb) as $l) {
            $layouts[(int) $l['id']] = $l['code'] . ' · ' . $l['name'];
        }
        $extra = ['versions' => [], 'shares' => [], 'subjects' => [], 'draft' => null];
        if ($old) {
            $extra['draft'] = Templates::draft((int) $old['id']);
            $extra['versions'] = Repo::all('SELECT v.*, u.username AS publisher FROM com_template_versions v LEFT JOIN sys_user_users u ON u.id = v.published_by
                                             WHERE v.template_id = ? AND v.deleted_at IS NULL ORDER BY v.version_no DESC', [$old['id']]);
            if ($old['_p']['manage']) {
                $extra['shares'] = Repo::all("SELECT s.*, CASE s.subject_type WHEN 'user' THEN (SELECT username FROM sys_user_users WHERE id = s.subject_id)
                                                   WHEN 'role' THEN (SELECT name FROM sys_acl_roles WHERE id = s.subject_id)
                                                   ELSE (SELECT name FROM sys_org_nodes WHERE id = s.subject_id) END AS subject_name
                                                FROM com_template_shares s WHERE s.template_id = ? AND s.deleted_at IS NULL ORDER BY s.subject_type, s.id", [$old['id']]);
                $extra['subjects'] = [
                    'user' => array_column(Repo::all("SELECT id, username AS name FROM sys_user_users WHERE deleted_at IS NULL AND status = 'active' ORDER BY username"), 'name', 'id'),
                    'role' => array_column(Repo::all("SELECT id, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name"), 'name', 'id'),
                    'node' => array_column(Repo::all("SELECT id, CONCAT(code, ' · ', name) AS name FROM sys_org_nodes WHERE deleted_at IS NULL ORDER BY path"), 'name', 'id'),
                ];
            }
        }
        $this->render('com_template/templates/form', $extra + ['title' => $old ? $old['code'] . ' · ' . $old['name'] : t('tpl.new'), 't' => $old, 'v' => $v, 'c' => $contents,
            'varsText' => $varsText, 'selModules' => $modules, 'error' => $error, 'langs' => $this->langs(), 'modules' => $this->moduleOptions(),
            'nodes' => $this->nodeOptions($perm, $old), 'layouts' => $layouts,
            'canPublish' => $old ? $old['_p']['publish'] : can('com_template.templates.approve')]);
    }

    public function createAction()
    {
        $type = (string) $this->request->getQuery('type', 'string', 'print');
        $this->form(null, ['type' => in_array($type, Templates::TYPES, true) ? $type : 'print', 'paper' => 'A4', 'orientation' => 'portrait', 'margin_mm' => 15,
            'visibility' => 'scope', 'status' => 'active'], [], '', []);
    }

    public function editAction($id = null)
    {
        $t = $this->load($id, 'edit');
        if (!$t) {
            return $this->home(t('msg.not_found'));
        }
        $w = $this->working($t);
        $mods = array_column(Repo::all('SELECT module FROM com_template_modules WHERE template_id = ? AND deleted_at IS NULL', [$t['id']]), 'module');
        $this->form($t, $t, $w ? Templates::contents((int) $w['id']) : [], Templates::variablesText(Templates::variables($w)), $mods);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->home();
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? $this->load($id, 'edit') : null;
        if ($id && !$old) {
            return $this->home(t('msg.not_found'));
        }
        $v = [];
        foreach (['code', 'name', 'type', 'category', 'description', 'module', 'doc_type', 'paper', 'orientation', 'visibility', 'status'] as $k) {
            $v[$k] = trim((string) $this->post($k, ''));
        }
        $v['code'] = strtoupper($v['code']);
        $v['type'] = $old ? $old['type'] : $v['type'];
        $v['margin_mm'] = max(0, min(50, (int) $this->post('margin_mm', 15)));
        $v['layout_id'] = $v['type'] === 'layout' ? null : ((int) $this->post('layout_id', 0) ?: null);
        $v['node_id'] = (int) $this->post('node_id', 0) ?: null;
        $v['is_default'] = $this->request->getPost('is_default') ? 1 : 0;
        if ($old ? !$old['_p']['publish'] : !can('com_template.templates.approve')) { // mac dinh / trang thai anh huong module dang dung
            $v['is_default'] = $old ? (int) $old['is_default'] : 0;
            $v['status'] = $old ? $old['status'] : 'active';
        }
        $moduleList = $this->moduleOptions();
        $shared = array_values(array_intersect(array_unique((array) $this->request->getPost('modules', null, [])), array_keys($moduleList)));
        if ($old && !$old['_p']['manage']) { // nguoi duoc chia se quyen sua chi sua noi dung, khong mo rong pham vi dung
            foreach (['visibility', 'module', 'node_id'] as $k) {
                $v[$k] = $k === 'node_id' ? ($old[$k] === null ? null : (int) $old[$k]) : (string) $old[$k];
            }
            $shared = array_column(Repo::all('SELECT module FROM com_template_modules WHERE template_id = ? AND deleted_at IS NULL', [$id]), 'module');
        }
        $contents = [];
        foreach ($this->langs() as $l) {
            $k = $l['code'];
            $contents[$k] = ['subject' => (string) $this->post("subject_$k", ''), 'body' => (string) $this->request->getPost("body_$k", null, ''), 'css' => (string) $this->request->getPost("css_$k", null, '')];
        }
        $varsText = (string) $this->request->getPost('variables', null, '');
        $note = (string) $this->post('change_note', '');
        [$vars, $badVar] = Templates::parseVariables($varsText);

        $err = null;
        $perm = $old ? 'com_template.templates.edit' : 'com_template.templates.add';
        $sameNode = $old && ($old['node_id'] === null ? null : (int) $old['node_id']) === $v['node_id'];
        if (!preg_match('/^[A-Z0-9][A-Z0-9_.\-]{1,59}$/', $v['code']) || $v['name'] === '' || mb_strlen($v['name']) > 150 || !in_array($v['type'], Templates::TYPES, true)
            || !in_array($v['paper'], Templates::PAPERS, true) || !in_array($v['orientation'], ['portrait', 'landscape'], true) || !in_array($v['visibility'], Templates::VISIBILITY, true)
            || !in_array($v['status'], ['active', 'inactive'], true) || ($v['module'] !== '' && !isset($moduleList[$v['module']]))
            || ($v['doc_type'] !== '' && !preg_match('/^[a-z0-9_.]{2,80}$/', $v['doc_type']))) {
            $err = t('msg.invalid_value');
        } elseif (Repo::val('SELECT id FROM com_template_templates WHERE code = ? AND id <> ?', [$v['code'], $id])) {
            $err = t('msg.duplicate') . ' (' . t('field.code') . ')';
        } elseif (!$sameNode && !$this->nodeAllowed($perm, $v['node_id'])) {
            $err = t('tpl.err.node');
        } elseif ($v['layout_id'] && !Repo::val("SELECT COUNT(*) FROM com_template_templates WHERE id = ? AND type = 'layout' AND deleted_at IS NULL", [$v['layout_id']])) {
            $err = t('msg.invalid_value') . ' (' . t('tpl.layout') . ')';
        } elseif ($badVar !== null) {
            $err = t('tpl.err.variable', ['line' => $badVar]);
        }
        $hasBody = false;
        if (!$err) {
            foreach ($contents as $k => $c) {
                if (strlen($c['body']) > Templates::MAX_BODY || strlen($c['css']) > 50000) {
                    $err = t('tpl.err.too_long') . " ($k)";
                    break;
                }
                $contents[$k]['body'] = $body = Sanitizer::html($c['body']);
                $contents[$k]['css'] = Sanitizer::css($c['css']);
                $bad = Renderer::check($body) ?? Renderer::check($c['subject']);
                if ($bad !== null) {
                    $err = t('tpl.err.syntax', ['tag' => $bad]) . " ($k)";
                    break;
                }
                if ($v['type'] === 'layout' && $body !== '' && !preg_match('/\{\{\s*content\s*\}\}/', $body)) {
                    $err = t('tpl.err.layout_content') . " ($k)";
                    break;
                }
                $hasBody = $hasBody || $body !== '';
            }
        }
        if (!$err && !$hasBody) {
            $err = t('tpl.err.need_content');
        }
        if ($err) {
            $this->form($old, $v + ['id' => $id], $contents, $varsText, $shared, $err);
            return;
        }

        $data = ['code' => $v['code'], 'name' => $v['name'], 'category' => mb_substr($v['category'], 0, 60) ?: null, 'description' => mb_substr($v['description'], 0, 500) ?: null,
            'module' => $v['module'] ?: null, 'doc_type' => $v['doc_type'] ?: null, 'layout_id' => $v['layout_id'], 'paper' => $v['paper'], 'orientation' => $v['orientation'],
            'margin_mm' => $v['margin_mm'], 'node_id' => $v['node_id'], 'visibility' => $v['visibility'], 'is_default' => $v['is_default'], 'status' => $v['status']];
        Logger::operation($old ? 'update' : 'create', 'com_template_templates' . ($old ? '#' . $id : ' ' . $v['code']));
        Repo::tx(function () use (&$id, $old, $data, $v, $contents, $vars, $note, $shared) {
            if ($old) {
                Repo::update('com_template_templates', $id, $data);
            } else {
                $id = Repo::insert('com_template_templates', $data + ['type' => $v['type'], 'owner_id' => $this->me()]);
            }
            if ($data['is_default'] && $data['doc_type']) { // moi (loai chung tu, loai mau, don vi) chi mot mau mac dinh
                foreach (Repo::all('SELECT id FROM com_template_templates WHERE doc_type = ? AND type = ? AND node_id <=> ? AND is_default = 1 AND id <> ? AND deleted_at IS NULL',
                    [$data['doc_type'], $v['type'], $data['node_id'], $id]) as $o) {
                    Repo::update('com_template_templates', $o['id'], ['is_default' => 0]);
                }
            }
            $this->saveModules($id, $shared);
            $current = $old ? $this->working(['id' => $id, 'current_version_id' => $old['current_version_id']]) : null;
            if (!$current || $this->contentChanged($current, $contents, $vars)) {
                Templates::saveDraft($id, $contents, $vars, $note);
            }
        });
        return $this->home(t('msg.saved'), 'success', 'com_template/templates/edit/' . $id);
    }

    private function contentChanged(array $version, array $contents, array $vars): bool
    {
        $have = Templates::contents((int) $version['id']);
        foreach ($contents as $k => $c) {
            $x = $have[$k] ?? [];
            if (trim($c['subject']) !== (string) ($x['subject'] ?? '') || $c['body'] !== (string) ($x['body'] ?? '') || $c['css'] !== (string) ($x['css'] ?? '')) {
                return true;
            }
        }
        return $vars !== Templates::variables($version);
    }

    private function saveModules(int $id, array $modules): void
    {
        $have = array_column(Repo::all('SELECT * FROM com_template_modules WHERE template_id = ?', [$id]), null, 'module');
        foreach ($modules as $m) {
            if (!isset($have[$m])) {
                Repo::insert('com_template_modules', ['template_id' => $id, 'module' => $m]);
            } elseif ($have[$m]['deleted_at'] !== null) {
                Repo::restore('com_template_modules', $have[$m]['id']);
            }
        }
        foreach ($have as $m => $r) {
            if ($r['deleted_at'] === null && !in_array($m, $modules, true)) {
                Repo::softDelete('com_template_modules', $r['id']);
            }
        }
    }

    // ------------------------------------------------------------------ phien ban
    public function publishAction()
    {
        $t = $this->posted('publish');
        if (!$t) {
            return $this->home(t('msg.forbidden'));
        }
        Logger::operation('update', 'com_template publish #' . $t['id']);
        try {
            Templates::publish((int) $t['id']);
            $this->flash('success', t('tpl.published_ok'));
        } catch (TemplateException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('com_template/templates/' . ($t['_p']['edit'] ? 'edit/' : 'preview/') . $t['id']);
    }

    public function restoreversionAction()
    {
        $t = $this->posted('edit');
        if (!$t) {
            return $this->home(t('msg.forbidden'));
        }
        Logger::operation('update', 'com_template restore version #' . $t['id']);
        try {
            Templates::restoreVersion((int) $t['id'], (int) $this->request->getPost('version_id', 'int', 0));
            $this->flash('success', t('msg.restored'));
        } catch (TemplateException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('com_template/templates/edit/' . $t['id']);
    }

    /** Bo ban nhap (xoa mem), quay ve ban dang phat hanh. */
    public function discardAction()
    {
        $t = $this->posted('edit');
        $d = $t && $t['current_version_id'] ? Templates::draft((int) $t['id']) : null;
        if (!$d) {
            return $this->home(t('tpl.err.no_draft'));
        }
        Logger::operation('delete', 'com_template_versions#' . $d['id']);
        Repo::softDelete('com_template_versions', $d['id']);
        return $this->home(t('msg.deleted'), 'success', 'com_template/templates/edit/' . $t['id']);
    }

    // ------------------------------------------------------------------ xoa / khoi phuc / sao chep
    public function deleteAction()
    {
        $t = $this->posted('delete');
        if (!$t) {
            return $this->home(t('msg.forbidden'));
        }
        if (Repo::val('SELECT COUNT(*) FROM com_template_templates WHERE layout_id = ? AND deleted_at IS NULL', [$t['id']])) {
            return $this->home(t('tpl.err.layout_used'));
        }
        Logger::operation('delete', 'com_template_templates#' . $t['id']);
        Repo::softDelete('com_template_templates', $t['id']);
        return $this->home(t('msg.deleted'), 'success');
    }

    public function restoreAction()
    {
        $t = $this->posted('delete', true);
        if (!$t || $t['deleted_at'] === null) {
            return $this->home(t('msg.not_found'));
        }
        Logger::operation('restore', 'com_template_templates#' . $t['id']);
        Repo::restore('com_template_templates', $t['id']);
        return $this->home(t('msg.restored'), 'success', 'com_template/templates?trash=1');
    }

    private function freeCode(string $base): string
    {
        $code = $base;
        for ($n = 2; Repo::val('SELECT COUNT(*) FROM com_template_templates WHERE code = ?', [$code]); $n++) {
            $code = substr($base, 0, 54) . '-' . $n;
        }
        return $code;
    }

    public function copyAction()
    {
        $t = $this->posted('view');
        if (!$t) {
            return $this->home(t('msg.not_found'));
        }
        $node = $t['node_id'] === null ? null : (int) $t['node_id'];
        if (!$this->nodeAllowed('com_template.templates.add', $node)) {
            return $this->home(t('tpl.err.node'));
        }
        // nguoi chi duoc dung mau chi sao duoc ban da phat hanh
        $src = $t['_p']['edit'] ? $this->working($t) : Repo::one('SELECT * FROM com_template_versions WHERE id = ?', [(int) $t['current_version_id']]);
        if (!$src) {
            return $this->home(t('msg.not_found'));
        }
        Logger::operation('create', 'com_template_templates copy of #' . $t['id']);
        $id = Repo::tx(function () use ($t, $src): int {
            $data = array_intersect_key($t, array_flip(['type', 'category', 'description', 'module', 'doc_type', 'layout_id', 'paper', 'orientation', 'margin_mm', 'node_id']));
            $id = Repo::insert('com_template_templates', $data + ['code' => $this->freeCode(substr($t['code'], 0, 54) . '-COPY'), 'name' => mb_substr($t['name'] . ' (copy)', 0, 150),
                'visibility' => 'private', 'status' => 'active', 'is_default' => 0, 'owner_id' => $this->me()]);
            Templates::saveDraft($id, array_map(fn($c) => ['subject' => (string) $c['subject'], 'body' => (string) $c['body'], 'css' => (string) $c['css']], Templates::contents((int) $src['id'])),
                Templates::variables($src), null);
            return $id;
        });
        return $this->home(t('msg.saved'), 'success', 'com_template/templates/edit/' . $id);
    }

    /** Sao chep mot lan mau email sys_email thanh mau com_template (ban nhap). Khong dong bo nguoc. */
    public function importmailAction()
    {
        $src = $this->request->isPost() && can('sys_email.templates.view') && $this->nodeAllowed('com_template.templates.add', null)
            ? Repo::find('sys_email_templates', (int) $this->request->getPost('mail_id', 'int', 0)) : null;
        if (!$src) {
            return $this->home(t('msg.not_found'));
        }
        $contents = [];
        foreach (Repo::all('SELECT * FROM sys_email_template_langs WHERE template_id = ?', [$src['id']]) as $c) {
            $contents[$c['lang_code']] = ['subject' => (string) $c['subject'], 'body' => (string) $c['body_html'], 'css' => ''];
        }
        if (!$contents) {
            return $this->home(t('tpl.err.need_content'));
        }
        Logger::operation('create', 'com_template_templates from sys_email_templates#' . $src['id']);
        $id = Repo::tx(function () use ($src, $contents): int {
            $base = strtoupper((string) preg_replace('/[^A-Za-z0-9_.\-]/', '_', 'MAIL_' . $src['code']));
            $id = Repo::insert('com_template_templates', ['code' => $this->freeCode(substr($base, 0, 54)), 'name' => $src['name'], 'type' => 'email', 'description' => $src['description'],
                'visibility' => 'scope', 'status' => 'active', 'owner_id' => $this->me()]);
            Templates::saveDraft($id, $contents, [], null);
            return $id;
        });
        return $this->home(t('msg.saved'), 'success', 'com_template/templates/edit/' . $id);
    }

    // ------------------------------------------------------------------ chia se
    public function shareAction()
    {
        $t = $this->posted('manage');
        if (!$t) {
            return $this->home(t('msg.forbidden'));
        }
        [$type, $sid] = explode(':', (string) $this->post('subject', ''), 2) + [1 => '0'];
        $sid = (int) $sid;
        if (!in_array($type, ['user', 'role', 'node'], true) || !Access::validSubject($type, $sid)) {
            return $this->home(t('msg.invalid_value'), 'danger', 'com_template/templates/edit/' . $t['id']);
        }
        $data = ['can_use' => 1, 'can_edit' => $this->request->getPost('can_edit') ? 1 : 0];
        Logger::operation('update', 'com_template share #' . $t['id'] . " $type:$sid");
        $old = Repo::one('SELECT id FROM com_template_shares WHERE template_id = ? AND subject_type = ? AND subject_id = ?', [$t['id'], $type, $sid]);
        if ($old) {
            Repo::update('com_template_shares', $old['id'], $data + ['deleted_at' => null, 'deleted_by' => null]);
        } else {
            Repo::insert('com_template_shares', $data + ['template_id' => $t['id'], 'subject_type' => $type, 'subject_id' => $sid]);
        }
        return $this->home(t('msg.saved'), 'success', 'com_template/templates/edit/' . $t['id']);
    }

    public function unshareAction()
    {
        $t = $this->posted('manage');
        $s = $t ? Repo::one('SELECT id FROM com_template_shares WHERE id = ? AND template_id = ? AND deleted_at IS NULL', [(int) $this->request->getPost('share_id', 'int', 0), $t['id']]) : null;
        if (!$s) {
            return $this->home(t('msg.not_found'));
        }
        Logger::operation('delete', 'com_template_shares#' . $s['id']);
        Repo::softDelete('com_template_shares', $s['id']);
        return $this->home(t('msg.deleted'), 'success', 'com_template/templates/edit/' . $t['id']);
    }

    // ------------------------------------------------------------------ xem truoc / xuat
    /** Phien ban duoc xem: nguoi chi duoc dung mau chi thay ban phat hanh. */
    private function viewVersion(array $t): ?array
    {
        $full = $t['_p']['edit'] || $t['_p']['publish'];
        $vid = (int) $this->request->get('v', 'int', 0);
        if (!$full) {
            $vid = (int) $t['current_version_id'];
        }
        if ($vid) {
            return Repo::one('SELECT * FROM com_template_versions WHERE id = ? AND template_id = ? AND deleted_at IS NULL', [$vid, $t['id']]);
        }
        return $full ? $this->working($t) : null;
    }

    /** Dung mau voi du lieu thu (JSON nguoi dung nhap, mac dinh tu gia tri mau cua bien). @return array{0:?array,1:string,2:?string,3:string} */
    private function renderSample(array $t, array $version): array
    {
        $lang = (string) $this->request->get('lang', 'string', di('lang')->code());
        $json = trim((string) $this->request->getPost('data', null, ''));
        $vars = $json !== '' ? json_decode($json, true) : Templates::sample(Templates::variables($version));
        $text = $json !== '' ? $json : (string) json_encode($vars ?: new \stdClass(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!is_array($vars) || strlen($json) > 200000) {
            return [null, $text, t('tpl.err.json'), $lang];
        }
        try {
            return [Templates::build($t, $version, $vars, $lang), $text, null, $lang];
        } catch (TemplateException $e) {
            return [null, $text, $e->getMessage(), $lang];
        }
    }

    public function previewAction($id = null)
    {
        $t = $this->load($id);
        $version = $t ? $this->viewVersion($t) : null;
        if (!$version) {
            return $this->home(t('msg.not_found'));
        }
        [$out, $data, $err, $lang] = $this->renderSample($t, $version);
        $this->render('com_template/templates/preview', ['title' => t('tpl.preview') . ': ' . $t['code'], 't' => $t, 'version' => $version, 'out' => $out, 'data' => $data, 'error' => $err,
            'lang' => $lang, 'langs' => $this->langs()]);
    }

    public function exportAction($id = null)
    {
        $t = $this->load($id);
        $version = $t ? $this->viewVersion($t) : null;
        $fmt = (string) $this->request->get('fmt', 'string', 'html');
        if (!$version || !in_array($fmt, ['html', 'doc', 'txt'], true)) {
            return $this->home(t('msg.not_found'));
        }
        [$out, , $err] = $this->renderSample($t, $version);
        if (!$out) {
            return $this->home($err, 'danger', 'com_template/templates/preview/' . $t['id']);
        }
        Logger::operation('view', 'com_template export ' . $fmt . ' #' . $t['id']);
        $name = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $t['code']) . '_v' . $version['version_no'] . '_' . $out['lang'] . '.' . $fmt;
        return match ($fmt) {
            'doc' => $this->download($name, "\xEF\xBB\xBF" . $out['page'], 'application/msword'),
            'txt' => $this->download($name, "\xEF\xBB\xBF" . $out['subject'] . "\r\n\r\n" . $out['text'], 'text/plain'),
            default => $this->download($name, $out['page'], 'text/html'),
        };
    }
}
