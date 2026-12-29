<?php
declare(strict_types=1);

namespace App\Modules\Sys_email\Controllers;

use App\Core\Approvers;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Mail\Mail;
use App\Core\Notify;
use App\Core\Repo;

/** Gui email hang loat theo mau: nguoi dung/vai tro/don vi/tat ca (+ danh sach email ngoai he thong), hen gio, bien dung chung. */
class BatchesController extends BaseController
{
    protected string $permFunc = 'batches';
    protected array $actionPerm = ['cancel' => 'edit', 'run' => 'edit'];
    private const MAX = 5000;

    private function unscoped(): bool
    {
        return di('acl')->scope('sys_email.batches.add') === null;
    }

    private function own(): array
    {
        return di('acl')->isSuper() ? ['1=1', []] : ['b.created_by = ?', [di('auth')->id()]];
    }

    public function indexAction()
    {
        [$w, $b] = $this->own();
        $where = [$w, 'b.deleted_at IS NULL'];
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = 'b.name LIKE ?';
            $b[] = '%' . Repo::likeEscape($q) . '%';
        }
        $pg = Repo::page("b.*, t.code AS tpl_code, (SELECT COUNT(*) FROM sys_email_messages m WHERE m.batch_id = b.id AND m.status = 'sent') AS sent_n,
            (SELECT COUNT(*) FROM sys_email_messages m WHERE m.batch_id = b.id AND m.status = 'failed') AS failed_n,
            (SELECT COUNT(*) FROM sys_email_messages m WHERE m.batch_id = b.id AND m.status IN ('queued','sending')) AS queued_n",
            'sys_email_batches b JOIN sys_email_templates t ON t.id = b.template_id', $where, $b, 'b.id DESC', $this->page());
        $this->render('sys_email/batches/index', ['title' => t('menu.mail_batches'), 'pg' => $pg, 'q' => $q ?? '', 'canAdd' => can('sys_email.batches.add'), 'canEdit' => can('sys_email.batches.edit')]);
    }

    private function form(array $v = [], ?string $err = null): void
    {
        $o = Approvers::options();
        $aud = ['user' => t('wf.assignee.user'), 'role' => t('wf.assignee.role'), 'node' => t('wf.assignee.node')];
        if ($this->unscoped()) {
            $aud['all'] = t('nt.aud.all');
        }
        $tpls = [];
        foreach (Repo::all("SELECT id, code, name FROM sys_email_templates WHERE status = 'active' AND deleted_at IS NULL ORDER BY code") as $r) {
            $tpls[$r['id']] = $r['code'] . ' — ' . $r['name'];
        }
        $accs = [];
        foreach (Repo::all("SELECT id, code, name FROM sys_email_accounts WHERE status = 'active' AND deleted_at IS NULL ORDER BY code") as $r) {
            $accs[$r['id']] = $r['code'] . ' — ' . $r['name'];
        }
        $this->render('sys_email/batches/form', ['title' => t('ml.new_batch'), 'v' => $v, 'error' => $err, 'tpls' => $tpls, 'accs' => $accs, 'aud' => $aud, 'o' => $o, 'unscoped' => $this->unscoped()]);
    }

    public function createAction()
    {
        $this->form(['audience_type' => 'user']);
    }

    /** Nguoi nhan hop le: nguoi dung hoat dong co email, thuoc pham vi cua nguoi gui. @return array<int,array> */
    private function recipients(string $type, int $id): array
    {
        $ids = $type === 'all' ? Notify::audienceUsers('all', null) : Notify::audienceUsers($type, $id);
        if (!$ids) {
            return [];
        }
        [$ph, $bind] = Repo::in($ids);
        $sql = "SELECT u.id, u.email, u.full_name, u.username, l.code AS lang FROM sys_user_users u LEFT JOIN sys_lang_languages l ON l.id = u.language_id
                 WHERE u.id IN ($ph) AND u.status = 'active' AND u.deleted_at IS NULL AND u.email IS NOT NULL AND u.email <> ''";
        if (!$this->unscoped()) {
            [$sw, $sb] = di('acl')->scopeSql('sys_email.batches.add', 'un.node_id');
            $sql .= " AND EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = u.id AND $sw)";
            $bind = array_merge($bind, $sb);
        }
        return Repo::all($sql, $bind);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_email/batches');
        }
        $acl = di('acl');
        $type = (string) $this->post('audience_type', 'user');
        $v = ['name' => (string) $this->post('name', ''), 'template_id' => (int) $this->post('template_id', 0), 'account_id' => (int) $this->post('account_id', 0), 'audience_type' => $type,
              'audience_user' => (int) $this->post('audience_user', 0), 'audience_role' => (int) $this->post('audience_role', 0), 'audience_node' => (int) $this->post('audience_node', 0),
              'extra' => (string) $this->request->getPost('extra', null, ''), 'vars' => (string) $this->request->getPost('vars', null, ''), 'scheduled_at' => (string) $this->post('scheduled_at', '')];
        $err = null;
        $tpl = Repo::find('sys_email_templates', $v['template_id']);
        $id = $type === 'all' ? 0 : (int) ($v['audience_' . $type] ?? 0);
        $when = null;
        if ($v['scheduled_at'] !== '') {
            $ts = strtotime($v['scheduled_at']);
            $when = $ts ? date('Y-m-d H:i:s', $ts) : null;
        }
        $vars = [];
        foreach (preg_split('/\R/', $v['vars']) as $line) {
            if (preg_match('/^\s*([a-z0-9_]{1,40})\s*=\s*(.{0,500})$/i', $line, $m)) {
                $vars[strtolower($m[1])] = trim($m[2]);
            }
        }
        if ($v['name'] === '' || !$tpl || $tpl['status'] !== 'active' || $tpl['deleted_at'] !== null || !in_array($type, ['user', 'role', 'node', 'all'], true) || ($type !== 'all' && !$id) || ($v['scheduled_at'] !== '' && !$when)) {
            $err = t('msg.invalid_value');
        } elseif ($v['account_id'] && !Repo::val("SELECT id FROM sys_email_accounts WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$v['account_id']])) {
            $err = t('msg.invalid_value');
        } elseif (!$this->unscoped() && ($type === 'role' || ($type === 'node' && !in_array($id, $acl->scope('sys_email.batches.add') ?? [], true)) || trim($v['extra']) !== '')) {
            $err = t('msg.forbidden');
        }
        $to = [];
        if (!$err) {
            foreach ($this->recipients($type, $id) as $u) {
                $to[strtolower($u['email'])] = ['email' => $u['email'], 'name' => $u['full_name'], 'user_id' => (int) $u['id'], 'lang' => $u['lang'] ?: 'vi'];
            }
            foreach (Mail::emails($v['extra']) as $em) {
                $to[strtolower($em)] ??= ['email' => $em, 'name' => null, 'lang' => 'vi'];
            }
            if (!$to) {
                $err = t('ml.err.no_recipient');
            } elseif (count($to) > self::MAX) {
                $err = t('ml.err.too_many', ['max' => self::MAX]);
            }
        }
        if ($err) {
            $this->form($v, $err);
            return;
        }
        Logger::operation('create', 'sys_email_batches (new) recipients=' . count($to));
        $audLabel = $type === 'all' ? t('nt.aud.all') : Approvers::label($type, $id);
        $bid = Repo::tx(function () use ($v, $tpl, $to, $vars, $when, $audLabel) {
            $bid = Repo::insert('sys_email_batches', ['name' => $v['name'], 'template_id' => (int) $tpl['id'], 'account_id' => $v['account_id'] ?: null, 'audience' => mb_substr($audLabel, 0, 480),
                'variables' => $vars ? json_encode($vars, JSON_UNESCAPED_UNICODE) : null, 'total_count' => count($to), 'scheduled_at' => $when, 'status' => 'queued']);
            Mail::fromTemplate((string) $tpl['code'], array_values($to), $vars, ['batch_id' => $bid, 'source' => 'bulk', 'account_id' => $v['account_id'] ?: null, 'send_after' => $when]);
            return $bid;
        });
        if (!$when) {
            Mail::process(30, (int) $bid);
        }
        $this->flash('success', t('ml.batch_created', ['n' => count($to)]));
        return $this->redirect('sys_email/batches/view/' . $bid);
    }

    private function find($id): ?array
    {
        [$w, $b] = $this->own();
        return Repo::one("SELECT b.*, t.code AS tpl_code FROM sys_email_batches b JOIN sys_email_templates t ON t.id = b.template_id WHERE b.id = ? AND b.deleted_at IS NULL AND $w", array_merge([(int) $id], $b));
    }

    public function viewAction($id = null)
    {
        $b = $this->find($id);
        if (!$b) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_email/batches');
        }
        $st = array_column(Repo::all('SELECT status, COUNT(*) c FROM sys_email_messages WHERE batch_id = ? GROUP BY status', [$b['id']]), 'c', 'status');
        $pg = Repo::page('m.id, m.to_email, m.status, m.attempts, m.max_attempts, m.last_error, m.sent_at', 'sys_email_messages m', ['m.batch_id = ?'], [$b['id']], 'm.id', $this->page());
        $this->render('sys_email/batches/view', ['title' => $b['name'], 'b' => $b, 'st' => $st, 'pg' => $pg, 'canEdit' => can('sys_email.batches.edit')]);
    }

    public function runAction()
    {
        $b = $this->request->isPost() ? $this->find($this->request->getPost('id', 'int', 0)) : null;
        if ($b && $b['status'] === 'queued') {
            Logger::operation('update', 'sys_email_batches#' . $b['id'] . ' run');
            Repo::exec("UPDATE sys_email_messages SET next_attempt_at = ? WHERE batch_id = ? AND status = 'queued'", [Repo::now(), $b['id']]);
            $r = Mail::process(100, (int) $b['id']);
            $this->flash('info', t('ml.processed', ['sent' => $r['sent'], 'failed' => $r['failed'], 'retry' => $r['retry']]));
        }
        return $this->redirect('sys_email/batches/view/' . (int) ($b['id'] ?? 0));
    }

    public function cancelAction()
    {
        $b = $this->request->isPost() ? $this->find($this->request->getPost('id', 'int', 0)) : null;
        if ($b && $b['status'] === 'queued') {
            Logger::operation('update', 'sys_email_batches#' . $b['id'] . ' cancel');
            Repo::exec("UPDATE sys_email_messages SET status = 'cancelled', updated_at = ? WHERE batch_id = ? AND status = 'queued'", [Repo::now(), $b['id']]);
            Repo::exec("UPDATE sys_email_batches SET status = 'cancelled', updated_at = ?, updated_by = ? WHERE id = ?", [Repo::now(), Repo::uid(), $b['id']]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_email/batches');
    }
}
