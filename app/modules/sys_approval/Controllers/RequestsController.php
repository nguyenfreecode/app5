<?php
declare(strict_types=1);

namespace App\Modules\Sys_approval\Controllers;

use App\Core\Approval;
use App\Core\Approvers;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Yeu cau phe duyet: hop thu cho toi duyet, yeu cau cua toi, tat ca; xem chi tiet + lich su; duyet/tu choi/yeu cau sua; gui lai; huy. */
class RequestsController extends BaseController
{
    protected string $permFunc = 'requests';
    // gui = add; duyet = approve; gui lai / huy: nguoi gui (service kiem tra), chi can quyen xem
    protected array $actionPerm = ['create' => 'add', 'submit' => 'add', 'act' => 'approve', 'resubmit' => 'view', 'cancel' => 'view'];

    /** Dieu kien nhin thay: trong pham vi quyen xem, hoac la nguoi gui, hoac dang cho minh duyet. */
    private function visible(): array
    {
        $uid = (int) di('auth')->id();
        [$sw, $sb] = di('acl')->scopeSql('sys_approval.requests.view', 't.node_id');
        $ids = array_column(Approval::inbox($uid), 'id');
        [$ph, $pb] = Repo::in($ids);
        return ["($sw OR t.requester_id = ? OR t.id IN ($ph))", array_merge($sb, [$uid], $pb)];
    }

    public function indexAction()
    {
        $uid = (int) di('auth')->id();
        $tab = (string) $this->request->getQuery('tab', 'string', can('sys_approval.requests.approve') ? 'inbox' : 'mine');
        $tab = in_array($tab, ['inbox', 'mine', 'all'], true) ? $tab : 'mine';
        $inbox = array_column(Approval::inbox($uid), 'id');
        $where = ['1=1'];
        $bind = [];
        if ($tab === 'inbox') {
            [$ph, $pb] = Repo::in($inbox);
            $where = ["t.id IN ($ph)"];
            $bind = $pb;
        } elseif ($tab === 'mine') {
            $where = ['t.requester_id = ?'];
            $bind = [$uid];
        } else {
            [$vw, $vb] = $this->visible();
            $where = [$vw];
            $bind = $vb;
        }
        if (($st = (string) $this->request->getQuery('status', 'string', '')) !== '') {
            $where[] = 't.status = ?';
            $bind[] = $st;
        }
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(t.title LIKE ? OR t.doc_type LIKE ?)';
            array_push($bind, ...array_fill(0, 2, '%' . Repo::likeEscape($q) . '%'));
        }
        $pg = Repo::page('t.*, u.username, rl.name AS level_name',
            "sys_approval_requests t JOIN sys_user_users u ON u.id = t.requester_id LEFT JOIN sys_approval_request_levels rl ON rl.request_id = t.id AND rl.round = t.round AND rl.status = 'pending'",
            $where, $bind, 't.id DESC', $this->page());
        $this->render('sys_approval/requests/index', ['title' => t('menu.requests'), 'pg' => $pg, 'tab' => $tab, 'q' => $q, 'st' => $st, 'inboxCount' => count($inbox)]);
    }

    private function load($id): ?array
    {
        [$vw, $vb] = $this->visible();
        return Repo::one("SELECT t.*, u.username, u.full_name, n.code AS node_code, n.name AS node_name, p.code AS policy_code, p.name AS policy_name, p.allow_self_approve,
                            wi.workflow_id, w.code AS wf_code, w.name AS wf_name, w.version AS wf_version
                            FROM sys_approval_requests t JOIN sys_user_users u ON u.id = t.requester_id
                       LEFT JOIN sys_org_nodes n ON n.id = t.node_id LEFT JOIN sys_approval_policies p ON p.id = t.policy_id
                       LEFT JOIN sys_workflow_instances wi ON wi.id = t.workflow_instance_id LEFT JOIN sys_workflow_workflows w ON w.id = wi.workflow_id
                           WHERE t.id = ? AND $vw", array_merge([(int) $id], $vb));
    }

    public function viewAction($id = null)
    {
        $r = $this->load($id);
        if (!$r) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_approval/requests');
        }
        $uid = (int) di('auth')->id();
        $levels = Repo::all('SELECT * FROM sys_approval_request_levels WHERE request_id = ? ORDER BY round, level_no', [$r['id']]);
        $hist = Repo::all('SELECT h.*, u.username, u.full_name FROM sys_approval_history h LEFT JOIN sys_user_users u ON u.id = h.user_id WHERE h.request_id = ? ORDER BY h.id', [$r['id']]);
        $canAct = false;
        if ($r['status'] === 'pending' && can('sys_approval.requests.approve')) {
            $canAct = in_array((int) $r['id'], array_map('intval', array_column(Approval::inbox($uid), 'id')), true);
        }
        $this->render('sys_approval/requests/view', [
            'title' => t('menu.requests') . ' #' . $r['id'], 'r' => $r, 'levels' => $levels, 'hist' => $hist, 'canAct' => $canAct,
            'canResubmit' => $r['status'] === 'revision' && ((int) $r['requester_id'] === $uid || can('sys_approval.requests.edit')),
            'canCancel' => in_array($r['status'], ['pending', 'revision'], true) && ((int) $r['requester_id'] === $uid || can('sys_approval.requests.delete')),
        ]);
    }

    public function createAction()
    {
        $this->showForm([]);
    }

    private function showForm(array $vals, ?string $error = null): void
    {
        $policies = [];
        foreach (Repo::all("SELECT id, code, name, doc_type FROM sys_approval_policies WHERE status = 'active' AND deleted_at IS NULL ORDER BY doc_type, code") as $p) {
            $policies[$p['id']] = $p['name'] . ' — ' . $p['doc_type'] . ' (' . $p['code'] . ')';
        }
        [$sw, $sb] = di('acl')->scopeSql('sys_approval.requests.add', 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        $this->render('sys_approval/requests/form', ['title' => t('ap.new_request'), 'policies' => $policies, 'nodes' => $nodes, 'vals' => $vals, 'error' => $error]);
    }

    public function submitAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_approval/requests');
        }
        $vals = ['policy_id' => (int) $this->request->getPost('policy_id', 'int', 0), 'title' => (string) $this->post('title'), 'amount' => (string) $this->post('amount', '0'),
                 'node_id' => (int) $this->request->getPost('node_id', 'int', 0), 'note' => (string) $this->post('note')];
        $policy = Repo::find('sys_approval_policies', $vals['policy_id']);
        $err = null;
        if (!$policy || $policy['status'] !== 'active' || $vals['title'] === '' || !is_numeric($vals['amount']) || (float) $vals['amount'] < 0) {
            $err = t('msg.invalid_value');
        } elseif (!$vals['node_id'] || !di('acl')->canNode('sys_approval.requests.add', $vals['node_id'])) {
            $err = t('msg.forbidden');
        } elseif ($policy['node_id']) {
            $pp = (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$policy['node_id']]);
            $np = (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$vals['node_id']]);
            if (!str_starts_with($np, $pp)) {
                $err = t('ap.err.policy_scope');
            }
        }
        if (!$err) {
            try {
                Logger::operation('create', 'submit approval request: ' . $vals['title']);
                $id = Approval::submit([
                    'doc_type' => $policy['doc_type'], 'doc_id' => 0, 'title' => $vals['title'], 'amount' => $vals['amount'],
                    'node_id' => $vals['node_id'], 'note' => $vals['note'] ?: null, 'policy_id' => $policy['id'],
                ]);
                $this->flash('success', t('ap.submitted'));
                return $this->redirect('sys_approval/requests/view/' . $id);
            } catch (\RuntimeException $e) {
                $err = $e->getMessage();
            }
        }
        $this->showForm($vals, $err);
    }

    public function actAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        $map = ['approve' => 'approve', 'reject' => 'reject', 'revise' => 'revise'];
        $decision = $map[(string) $this->request->getPost('decision')] ?? null;
        if ($this->request->isPost() && $decision && $this->load($id)) {
            try {
                Logger::operation($decision === 'approve' ? 'approve' : 'update', 'approval ' . $decision . ' request #' . $id);
                Approval::act($id, $decision, (string) $this->request->getPost('comment'), (int) di('auth')->id());
                $this->flash('success', t('ap.done.' . $decision));
            } catch (\RuntimeException $e) {
                $this->flash('danger', $e->getMessage());
            }
        }
        return $this->redirect('sys_approval/requests/view/' . $id);
    }

    public function resubmitAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        if ($this->request->isPost() && $this->load($id)) {
            $amount = (string) $this->post('amount', '0');
            $title = (string) $this->post('title');
            try {
                if ($title === '' || !is_numeric($amount) || (float) $amount < 0) {
                    throw new \RuntimeException(t('msg.invalid_value'));
                }
                Logger::operation('update', 'resubmit approval request #' . $id);
                Approval::resubmit($id, ['title' => $title, 'amount' => $amount, 'note' => $this->post('note') ?: null, 'comment' => (string) $this->post('comment')],
                    (int) di('auth')->id(), can('sys_approval.requests.edit'));
                $this->flash('success', t('ap.submitted'));
            } catch (\RuntimeException $e) {
                $this->flash('danger', $e->getMessage());
            }
        }
        return $this->redirect('sys_approval/requests/view/' . $id);
    }

    public function cancelAction()
    {
        $id = (int) $this->request->getPost('id', 'int', 0);
        if ($this->request->isPost() && $this->load($id)) {
            try {
                Logger::operation('update', 'cancel approval request #' . $id);
                Approval::cancel($id, (int) di('auth')->id(), can('sys_approval.requests.delete'));
                $this->flash('success', t('msg.saved'));
            } catch (\RuntimeException $e) {
                $this->flash('danger', $e->getMessage());
            }
        }
        return $this->redirect('sys_approval/requests/view/' . $id);
    }
}
