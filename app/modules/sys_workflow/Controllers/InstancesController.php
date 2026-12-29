<?php
declare(strict_types=1);

namespace App\Modules\Sys_workflow\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Workflow;

/** Cac lan chay quy trinh (instance): danh sach, chi tiet, chay thu / khoi dong thu cong, huy. */
class InstancesController extends BaseController
{
    protected string $permFunc = 'instances';
    protected array $actionPerm = ['start' => 'add', 'cancel' => 'delete'];

    private function scope(): array
    {
        [$sw, $sb] = di('acl')->scopeSql('sys_workflow.instances.view', 'i.node_id');
        $me = (int) di('auth')->id();
        return ["($sw OR i.created_by = ?)", array_merge($sb, [$me])];
    }

    public function indexAction()
    {
        [$sw, $sb] = $this->scope();
        $where = [$sw];
        $bind = $sb;
        if (($st = (string) $this->request->getQuery('status', 'string', '')) !== '') {
            $where[] = 'i.status = ?';
            $bind[] = $st;
        }
        if ($q = trim((string) $this->request->getQuery('q', 'string', ''))) {
            $where[] = '(i.title LIKE ? OR i.doc_type LIKE ? OR w.code LIKE ?)';
            array_push($bind, ...array_fill(0, 3, '%' . Repo::likeEscape($q) . '%'));
        }
        $pg = Repo::page('i.*, w.code AS wf_code, w.name AS wf_name, u.username',
            'sys_workflow_instances i JOIN sys_workflow_workflows w ON w.id = i.workflow_id LEFT JOIN sys_user_users u ON u.id = i.created_by', $where, $bind, 'i.id DESC', $this->page());
        $this->render('sys_workflow/instances/index', ['title' => t('menu.instances'), 'pg' => $pg, 'q' => $q, 'st' => $st]);
    }

    private function load($id): ?array
    {
        [$sw, $sb] = $this->scope();
        return Repo::one("SELECT i.*, w.code AS wf_code, w.name AS wf_name, u.username, u.full_name FROM sys_workflow_instances i
                            JOIN sys_workflow_workflows w ON w.id = i.workflow_id LEFT JOIN sys_user_users u ON u.id = i.created_by WHERE i.id = ? AND $sw", array_merge([(int) $id], $sb));
    }

    public function viewAction($id = null)
    {
        $inst = $this->load($id);
        if (!$inst) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_workflow/instances');
        }
        $tasks = Repo::all('SELECT t.*, s.name AS step_name, s.code AS step_code, u.username AS acted_user FROM sys_workflow_tasks t JOIN sys_workflow_steps s ON s.id = t.step_id LEFT JOIN sys_user_users u ON u.id = t.acted_by WHERE t.instance_id = ? ORDER BY t.id', [$inst['id']]);
        $hist = Repo::all('SELECT h.*, s.name AS step_name, u.username FROM sys_workflow_history h LEFT JOIN sys_workflow_steps s ON s.id = h.step_id LEFT JOIN sys_user_users u ON u.id = h.user_id WHERE h.instance_id = ? ORDER BY h.id', [$inst['id']]);
        $reqs = Repo::all('SELECT id, title, status FROM sys_approval_requests WHERE workflow_instance_id = ? ORDER BY id', [$inst['id']]);
        $this->render('sys_workflow/instances/view', ['title' => t('menu.instances') . ' #' . $inst['id'], 'inst' => $inst, 'tasks' => $tasks, 'hist' => $hist, 'reqs' => $reqs]);
    }

    public function startAction()
    {
        $acl = di('acl');
        [$sw, $sb] = $acl->scopeSql('sys_workflow.instances.add', 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        $wfs = [];
        foreach (Repo::all("SELECT id, code, name, doc_type FROM sys_workflow_workflows WHERE status = 'active' AND deleted_at IS NULL ORDER BY code") as $w) {
            $wfs[$w['id']] = $w['code'] . ' · ' . $w['name'] . ' (' . $w['doc_type'] . ')';
        }
        $vals = ['title' => '', 'node_id' => '', 'workflow_id' => '', 'payload' => "{\n  \"amount\": 0\n}"];
        $error = null;
        if ($this->request->isPost()) {
            $vals = ['title' => (string) $this->post('title'), 'node_id' => (int) $this->request->getPost('node_id', 'int', 0),
                     'workflow_id' => (int) $this->request->getPost('workflow_id', 'int', 0), 'payload' => (string) $this->request->getPost('payload')];
            $payload = $vals['payload'] === '' ? [] : json_decode($vals['payload'], true);
            $wf = Repo::find('sys_workflow_workflows', $vals['workflow_id']);
            if ($vals['title'] === '' || !$wf || !is_array($payload)) {
                $error = t('msg.invalid_value') . ' (title / workflow / JSON)';
            } elseif (!$vals['node_id'] || !$acl->canNode('sys_workflow.instances.add', $vals['node_id'])) {
                $error = t('msg.forbidden');
            } else {
                try {
                    Logger::operation('create', 'start workflow ' . $wf['code']);
                    $id = Workflow::start(['workflow_id' => $wf['id'], 'doc_type' => $wf['doc_type'], 'doc_id' => 0, 'title' => $vals['title'], 'node_id' => $vals['node_id'], 'payload' => $payload]);
                    $inst = Repo::find('sys_workflow_instances', $id, true);
                    $inst['status'] === 'failed' ? $this->flash('danger', t('wf.err.failed') . ' ' . $inst['last_error']) : $this->flash('success', t('msg.saved'));
                    return $this->redirect('sys_workflow/instances/view/' . $id);
                } catch (\RuntimeException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        $this->render('sys_workflow/instances/start', ['title' => t('wf.start'), 'nodes' => $nodes, 'wfs' => $wfs, 'vals' => $vals, 'error' => $error]);
    }

    public function cancelAction()
    {
        $inst = $this->request->isPost() ? $this->load($this->request->getPost('id', 'int')) : null;
        if (!$inst) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_workflow/instances');
        }
        try {
            Logger::operation('update', 'cancel workflow instance #' . $inst['id']);
            Workflow::cancel((int) $inst['id'], (int) di('auth')->id(), trim((string) $this->request->getPost('reason')));
            $this->flash('success', t('msg.saved'));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('sys_workflow/instances/view/' . $inst['id']);
    }
}
