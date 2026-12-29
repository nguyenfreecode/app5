<?php
declare(strict_types=1);

namespace App\Modules\Sys_sequence\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Numbering;
use App\Core\Repo;

/** Lich su ma da cap (chi doc, khong sua/xoa) + cap ma thu cong. */
class IssuedController extends BaseController
{
    protected string $permFunc = 'issued';
    protected array $actionPerm = ['create' => 'add', 'issue' => 'add'];

    private function scope(): array
    {
        [$w, $b] = di('acl')->scopeSql('sys_sequence.issued.view', 'i.node_id');
        // ma khong gan don vi (node_id NULL) chi hien thi cho nguoi co quyen toan he thong
        return di('acl')->scope('sys_sequence.issued.view') === null ? ['1=1', []] : [$w, $b];
    }

    public function indexAction()
    {
        [$sw, $sb] = $this->scope();
        $where = [$sw];
        $bind = $sb;
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(i.code LIKE ? OR i.doc_type LIKE ? OR i.note LIKE ?)';
            $l = '%' . Repo::likeEscape($q) . '%';
            array_push($bind, $l, $l, $l);
        }
        if ($rid = (int) $this->request->getQuery('rule', 'int', 0)) {
            $where[] = 'i.rule_id = ?';
            $bind[] = $rid;
        }
        $pg = Repo::page('i.*, r.code AS rule_code, n.code AS node_code, u.username',
            'sys_sequence_issued i JOIN sys_sequence_rules r ON r.id = i.rule_id LEFT JOIN sys_org_nodes n ON n.id = i.node_id LEFT JOIN sys_user_users u ON u.id = i.issued_by',
            $where, $bind, 'i.id DESC', $this->page());
        $rules = Repo::all('SELECT id, code FROM sys_sequence_rules WHERE deleted_at IS NULL ORDER BY code');
        $this->render('sys_sequence/issued/index', ['title' => t('menu.numbering_issued'), 'pg' => $pg, 'q' => $q, 'rid' => $rid, 'rules' => $rules, 'canAdd' => can('sys_sequence.issued.add')]);
    }

    private function form(array $vals = [], ?string $error = null): void
    {
        $rules = [];
        foreach (Repo::all("SELECT id, code, name, doc_type FROM sys_sequence_rules WHERE status = 'active' AND deleted_at IS NULL ORDER BY doc_type, code") as $r) {
            $rules[$r['id']] = $r['name'] . ' — ' . $r['doc_type'] . ' (' . $r['code'] . ')';
        }
        [$sw, $sb] = di('acl')->scopeSql('sys_sequence.issued.add', 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        $this->render('sys_sequence/issued/form', ['title' => t('nr.issue_manual'), 'rules' => $rules, 'nodes' => $nodes, 'vals' => $vals, 'error' => $error]);
    }

    public function createAction()
    {
        $this->form();
    }

    public function issueAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_sequence/issued');
        }
        $vals = ['rule_id' => (int) $this->request->getPost('rule_id', 'int', 0), 'node_id' => (int) $this->request->getPost('node_id', 'int', 0),
                 'date' => (string) $this->post('date', date('Y-m-d')), 'note' => (string) $this->post('note')];
        $rule = Repo::find('sys_sequence_rules', $vals['rule_id']);
        $err = null;
        $ts = strtotime($vals['date']);
        if (!$rule || $rule['status'] !== 'active' || !$ts || date('Y-m-d', $ts) !== $vals['date']) {
            $err = t('msg.invalid_value');
        } elseif (!$vals['node_id'] || !di('acl')->canNode('sys_sequence.issued.add', $vals['node_id'])) {
            $err = t('msg.forbidden');
        } elseif ($rule['node_id']) {
            $rp = (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$rule['node_id']]);
            $np = (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$vals['node_id']]);
            if (!str_starts_with($np, $rp)) {
                $err = t('nr.err.rule_scope');
            }
        }
        if (!$err) {
            try {
                Logger::operation('create', 'numbering manual issue rule#' . $rule['id']);
                $code = Numbering::next($rule['doc_type'], $vals['node_id'], ['rule_id' => $rule['id'], 'date' => $vals['date'], 'note' => $vals['note'] ?: t('nr.manual')]);
                $this->flash('success', t('nr.issued_ok', ['code' => $code]));
                return $this->redirect('sys_sequence/issued');
            } catch (\RuntimeException $e) {
                $err = $e->getMessage();
            }
        }
        $this->form($vals, $err);
    }
}
