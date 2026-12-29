<?php
declare(strict_types=1);

namespace App\Modules\Sys_email\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Mail\Mail;
use App\Core\Repo;

/** Mau email theo nghiep vu; noi dung theo tung ngon ngu. Bien dang {{ten}}; gia tri duoc ma hoa HTML khi chen vao. */
class TemplatesController extends BaseController
{
    protected string $permFunc = 'templates';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['preview' => 'view'];

    private function langs(): array
    {
        return Repo::all("SELECT code, name FROM sys_lang_languages WHERE status = 'active' AND deleted_at IS NULL ORDER BY sort_order, code");
    }

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $where = [$trash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL'];
        $bind = [];
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(t.code LIKE ? OR t.name LIKE ? OR t.event LIKE ?)';
            $l = '%' . Repo::likeEscape($q) . '%';
            array_push($bind, $l, $l, $l);
        }
        $pg = Repo::page("t.*, (SELECT GROUP_CONCAT(lang_code ORDER BY lang_code SEPARATOR ', ') FROM sys_email_template_langs l WHERE l.template_id = t.id) AS langs",
            'sys_email_templates t', $where, $bind, 't.event, t.code', $this->page());
        $this->render('sys_email/templates/index', ['title' => t('menu.mail_templates'), 'pg' => $pg, 'q' => $q, 'trash' => $trash]);
    }

    private function form(?array $row, array $vals, array $contents, ?string $error = null): void
    {
        $this->render('sys_email/templates/form', ['title' => t('menu.mail_templates'), 'row' => $row, 'v' => $vals, 'c' => $contents, 'langs' => $this->langs(), 'error' => $error]);
    }

    public function createAction()
    {
        $this->form(null, ['status' => 'active', 'event' => '*'], []);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('sys_email_templates', (int) $id);
        if (!$r || $r['deleted_at'] !== null) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_email/templates');
        }
        $c = array_column(Repo::all('SELECT * FROM sys_email_template_langs WHERE template_id = ?', [$r['id']]), null, 'lang_code');
        $this->form($r, $r, $c);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_email/templates');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('sys_email_templates', $id) : null;
        if ($id && (!$old || $old['deleted_at'] !== null)) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_email/templates');
        }
        $v = ['code' => $this->post('code', ''), 'name' => $this->post('name', ''), 'event' => $this->post('event', '*'), 'description' => $this->post('description', ''),
              'status' => $this->post('status', 'active')];
        $c = [];
        foreach ($this->langs() as $l) {
            $k = $l['code'];
            $c[$k] = ['lang_code' => $k, 'subject' => (string) $this->post("subject_$k", ''), 'body_html' => (string) $this->request->getPost("body_$k", null, ''), 'body_text' => null];
        }
        $err = null;
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,50}$/', $v['code']) || $v['name'] === '' || !preg_match('/^(\*|[A-Za-z0-9_.\-]{1,100})$/', $v['event']) || !in_array($v['status'], ['active', 'inactive'], true)) {
            $err = t('msg.invalid_value');
        } elseif (Repo::val('SELECT id FROM sys_email_templates WHERE code = ? AND id <> ?', [$v['code'], $id])) {
            $err = t('msg.duplicate');
        } elseif (!array_filter($c, fn($x) => $x['subject'] !== '' && trim($x['body_html']) !== '')) {
            $err = t('ml.err.need_content');
        }
        if ($err) {
            $this->form($old, $v, $c, $err);
            return;
        }
        Logger::operation($id ? 'update' : 'create', 'sys_email_templates' . ($id ? '#' . $id : ' (new)'));
        Repo::tx(function () use ($id, $v, $c) {
            $data = ['code' => $v['code'], 'name' => $v['name'], 'event' => $v['event'], 'description' => $v['description'] ?: null, 'status' => $v['status']];
            if ($id) {
                Repo::update('sys_email_templates', $id, $data);
            } else {
                $id = Repo::insert('sys_email_templates', $data);
            }
            foreach ($c as $k => $x) {
                if ($x['subject'] === '' || trim($x['body_html']) === '') {
                    Repo::exec('DELETE FROM sys_email_template_langs WHERE template_id = ? AND lang_code = ?', [$id, $k]);
                    continue;
                }
                $x['body_text'] = Mail::htmlToText($x['body_html']);
                $ex = Repo::val('SELECT id FROM sys_email_template_langs WHERE template_id = ? AND lang_code = ?', [$id, $k]);
                Repo::exec($ex ? 'UPDATE sys_email_template_langs SET subject = ?, body_html = ?, body_text = ? WHERE id = ?'
                    : 'INSERT INTO sys_email_template_langs (subject, body_html, body_text, template_id, lang_code) VALUES (?,?,?,?,?)',
                    $ex ? [$x['subject'], $x['body_html'], $x['body_text'], $ex] : [$x['subject'], $x['body_html'], $x['body_text'], $id, $k]);
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_email/templates');
    }

    public function deleteAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_email_templates', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && $r['deleted_at'] === null) {
            Logger::operation('delete', 'sys_email_templates#' . $r['id']);
            Repo::softDelete('sys_email_templates', (int) $r['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_email/templates');
    }

    public function restoreAction()
    {
        $r = $this->request->isPost() ? Repo::find('sys_email_templates', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($r && $r['deleted_at'] !== null) {
            Logger::operation('restore', 'sys_email_templates#' . $r['id']);
            Repo::restore('sys_email_templates', (int) $r['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys_email/templates?trash=1');
    }

    /** Xem truoc voi du lieu mau (HTML duoc hien trong iframe sandbox). */
    public function previewAction($id = null)
    {
        $r = Repo::find('sys_email_templates', (int) $id);
        if (!$r) {
            return $this->redirect('sys_email/templates');
        }
        $lang = (string) $this->request->getQuery('lang', 'string', 'vi');
        $tl = Mail::templateLang((int) $r['id'], $lang);
        $vars = ['name' => 'Nguyen Van A', 'email' => 'a@example.com', 'title' => t('ml.sample_title'), 'body' => t('ml.sample_body'), 'link' => Mail::appUrl() . '/', 'app_url' => Mail::appUrl(),
                 'date' => date('Y-m-d H:i'), 'username' => 'user', 'category' => 'approval'];
        $out = $tl ? Mail::render($tl, $vars) : ['', '', ''];
        $this->render('sys_email/templates/preview', ['title' => t('ml.preview') . ': ' . $r['code'], 'r' => $r, 'out' => $out, 'lang' => $lang, 'langs' => $this->langs()]);
    }
}
