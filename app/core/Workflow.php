<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Engine quy trinh dung chung (sys_workflow): tuan tu, song song (split/join) va re nhanh theo dieu kien.
 *
 * Module nghiep vu goi:
 *   $instId = Workflow::start(['doc_type' => 'bsn001.orders', 'doc_id' => 7, 'title' => 'Don hang 7', 'node_id' => 4, 'payload' => ['amount' => 25000000]]);
 *   $inst   = Workflow::instanceOf('bsn001.orders', 7);      // trang thai quy trinh cua chung tu
 * Hook ket thuc quy trinh (app/config/hooks.php): khoa 'wf:<doc_type>' => callable(array $instance, 'completed'|'rejected'|'cancelled'|'failed').
 *
 * Buoc: start, task (nguoi/bo phan xu ly), approval (goi sys_approval), condition (re nhanh), parallel_split, parallel_join, end.
 * Chuyen tiep (transition): action next|approve|reject|revise; dieu kien tren payload JSON; nhanh mac dinh.
 */
final class Workflow
{
    private const MAX_HOPS = 300;
    private static int $hops = 0;

    // ------------------------------------------------------------------ tra cuu
    public static function resolve(string $docType, ?int $nodeId): ?array
    {
        $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$nodeId]) : '';
        $best = null;
        $bestLen = -1;
        foreach (Repo::all("SELECT w.*, n.path AS node_path FROM sys_workflow_workflows w LEFT JOIN sys_org_nodes n ON n.id = w.node_id
                             WHERE w.doc_type = ? AND w.status = 'active' AND w.deleted_at IS NULL", [$docType]) as $w) {
            if ($w['node_id'] === null) {
                $len = 0;
            } elseif ($path !== '' && str_starts_with($path, (string) $w['node_path'])) {
                $len = strlen((string) $w['node_path']);
            } else {
                continue;
            }
            if ($len > $bestLen) {
                $best = $w;
                $bestLen = $len;
            }
        }
        return $best;
    }

    public static function instanceOf(string $docType, int $docId): ?array
    {
        return Repo::one('SELECT * FROM sys_workflow_instances WHERE doc_type = ? AND doc_id = ? ORDER BY id DESC LIMIT 1', [$docType, $docId]);
    }

    // ------------------------------------------------------------------ khoi dong
    /** @param array{doc_type:string,doc_id?:int,title:string,node_id?:?int,payload?:array,workflow_id?:?int} $doc @return int id instance */
    public static function start(array $doc): int
    {
        return Repo::tx(function () use ($doc): int {
            $nodeId = !empty($doc['node_id']) ? (int) $doc['node_id'] : null;
            $wf = !empty($doc['workflow_id']) ? Repo::find('sys_workflow_workflows', (int) $doc['workflow_id']) : self::resolve((string) $doc['doc_type'], $nodeId);
            if (!$wf) {
                throw new \RuntimeException(t('wf.err.no_workflow', ['doc' => $doc['doc_type']]));
            }
            if ($wf['status'] !== 'active') {
                throw new \RuntimeException(t('wf.err.not_active'));
            }
            $startStep = Repo::one("SELECT * FROM sys_workflow_steps WHERE workflow_id = ? AND step_type = 'start' AND deleted_at IS NULL LIMIT 1", [$wf['id']]);
            if (!$startStep) {
                throw new \RuntimeException(t('wf.err.no_start'));
            }
            $id = Repo::insert('sys_workflow_instances', [
                'workflow_id' => $wf['id'], 'doc_type' => $doc['doc_type'], 'doc_id' => (int) ($doc['doc_id'] ?? 0),
                'title' => mb_substr((string) $doc['title'], 0, 250), 'payload' => json_encode($doc['payload'] ?? new \stdClass(), JSON_UNESCAPED_UNICODE),
                'node_id' => $nodeId, 'status' => 'running',
            ], true, false);
            self::log($id, null, 'started', $wf['code'] . ' v' . $wf['version']);
            self::$hops = 0;
            self::enter(self::inst($id), $startStep, null);
            self::tryFinish($id);
            return $id;
        });
    }

    // ------------------------------------------------------------------ cong viec (task)
    /** Nguoi duoc phan cong hoan thanh buoc task. */
    public static function completeTask(int $taskId, string $comment, int $userId): void
    {
        Repo::tx(function () use ($taskId, $comment, $userId) {
            $task = Repo::one('SELECT * FROM sys_workflow_tasks WHERE id = ? FOR UPDATE', [$taskId]);
            if (!$task || $task['status'] !== 'pending' || $task['kind'] !== 'task') {
                throw new \RuntimeException(t('wf.err.task_not_pending'));
            }
            $inst = self::inst((int) $task['instance_id']);
            if ($inst['status'] !== 'running') {
                throw new \RuntimeException(t('wf.err.instance_not_running'));
            }
            if (!in_array($userId, self::taskCandidates($task, $inst), true)) {
                throw new \RuntimeException(t('wf.err.task_not_yours'));
            }
            Repo::exec("UPDATE sys_workflow_tasks SET status = 'done', result = 'next', comment = ?, acted_by = ?, acted_at = ? WHERE id = ?",
                [mb_substr(trim($comment), 0, 500) ?: null, $userId, Repo::now(), $taskId]);
            self::log((int) $inst['id'], (int) $task['step_id'], 'task_done', trim($comment), $userId);
            self::$hops = 0;
            $step = Repo::find('sys_workflow_steps', (int) $task['step_id'], true);
            self::leave($inst, $step, 'next');
            self::tryFinish((int) $inst['id']);
        });
    }

    /** Danh sach user co the thuc hien task. */
    public static function taskCandidates(array $task, array $inst): array
    {
        if ($task['assignee_type'] === 'requester') {
            return [(int) $inst['created_by']];
        }
        return Approvers::candidates($task['assignee_type'], $task['assignee_id'] ? (int) $task['assignee_id'] : null, $inst['node_id'] ? (int) $inst['node_id'] : null);
    }

    /** Cong viec dang cho $userId xu ly (kind = task). */
    public static function myTasks(int $userId): array
    {
        $rows = Repo::all(
            "SELECT t.*, s.name AS step_name, i.title, i.node_id, i.created_by, i.doc_type, i.doc_id, w.name AS workflow_name
               FROM sys_workflow_tasks t
               JOIN sys_workflow_instances i ON i.id = t.instance_id AND i.status = 'running'
               JOIN sys_workflow_steps s ON s.id = t.step_id
               JOIN sys_workflow_workflows w ON w.id = i.workflow_id
              WHERE t.status = 'pending' AND t.kind = 'task' ORDER BY t.id LIMIT 1000");
        $cache = [];
        $out = [];
        foreach ($rows as $r) {
            $key = $r['assignee_type'] . ':' . $r['assignee_id'] . ':' . ($r['node_id'] ?? 0) . ':' . $r['created_by'];
            $cache[$key] ??= self::taskCandidates($r, ['created_by' => $r['created_by'], 'node_id' => $r['node_id']]);
            if (in_array($userId, $cache[$key], true)) {
                $out[] = $r;
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ ket qua phe duyet
    /** Duoc Approval goi khi yeu cau thuoc buoc approval ket thuc. */
    public static function onApprovalResult(array $request, string $result): void
    {
        $task = Repo::one("SELECT * FROM sys_workflow_tasks WHERE id = ? AND kind = 'approval' AND status = 'pending'", [$request['workflow_task_id']]);
        if (!$task) {
            return;
        }
        $inst = self::inst((int) $task['instance_id']);
        if ($inst['status'] !== 'running' && $inst['status'] !== 'revision') {
            return;
        }
        if ($result === 'cancelled') {
            self::cancel((int) $inst['id'], (int) (Repo::uid() ?? 0), 'approval cancelled');
            return;
        }
        $action = ['approved' => 'approve', 'rejected' => 'reject', 'revision' => 'revise'][$result] ?? null;
        if (!$action) {
            return;
        }
        $step = Repo::find('sys_workflow_steps', (int) $task['step_id'], true);
        self::log((int) $inst['id'], (int) $step['id'], 'approval_' . $action, '#' . $request['id']);
        if ($action === 'revise' && !self::hasTransition((int) $step['id'], 'revise')) {
            // khong co nhanh 'revise': cho nguoi gui sua va gui lai yeu cau phe duyet
            Repo::exec("UPDATE sys_workflow_instances SET status = 'revision', updated_at = ? WHERE id = ?", [Repo::now(), $inst['id']]);
            return;
        }
        Repo::exec("UPDATE sys_workflow_tasks SET status = 'done', result = ?, acted_at = ? WHERE id = ?", [$action, Repo::now(), $task['id']]);
        self::$hops = 0;
        self::leave(self::inst((int) $inst['id']), $step, $action);
        self::tryFinish((int) $inst['id']);
    }

    /** Nguoi gui da gui lai yeu cau phe duyet sau khi sua. */
    public static function onApprovalResubmit(int $instanceId): void
    {
        $inst = self::inst($instanceId);
        if ($inst && $inst['status'] === 'revision') {
            Repo::exec("UPDATE sys_workflow_instances SET status = 'running', updated_at = ? WHERE id = ?", [Repo::now(), $instanceId]);
            self::log($instanceId, null, 'resumed', '');
        }
    }

    // ------------------------------------------------------------------ huy
    public static function cancel(int $instanceId, int $userId, string $reason = ''): void
    {
        Repo::tx(function () use ($instanceId, $userId, $reason) {
            $inst = Repo::one('SELECT * FROM sys_workflow_instances WHERE id = ? FOR UPDATE', [$instanceId]);
            if (!$inst || !in_array($inst['status'], ['running', 'revision', 'failed'], true)) {
                throw new \RuntimeException(t('wf.err.instance_not_running'));
            }
            self::finishInstance($inst, 'cancelled', $reason, $userId);
        });
    }

    /** Dong instance o trang thai cuoi: huy cac task con treo va yeu cau phe duyet lien quan. */
    private static function finishInstance(array $inst, string $status, string $msg = '', ?int $userId = null): void
    {
        $id = (int) $inst['id'];
        Repo::exec('UPDATE sys_workflow_instances SET status = ?, finished_at = ?, updated_at = ?, updated_by = ? WHERE id = ?', [$status, Repo::now(), Repo::now(), $userId, $id]);
        Repo::exec("UPDATE sys_workflow_tasks SET status = 'cancelled' WHERE instance_id = ? AND status = 'pending'", [$id]);
        Repo::exec('DELETE FROM sys_workflow_arrivals WHERE instance_id = ?', [$id]);
        foreach (Repo::all("SELECT id FROM sys_approval_requests WHERE workflow_instance_id = ? AND status IN ('pending','revision')", [$id]) as $r) {
            try {
                Approval::cancel((int) $r['id'], (int) ($userId ?? 0), true, true);
            } catch (\Throwable $e) {
            }
        }
        self::log($id, null, $status, $msg, $userId);
        $nk = ['completed' => ['nt.wf_completed', 'success'], 'rejected' => ['nt.wf_rejected', 'danger'], 'failed' => ['nt.wf_failed', 'danger']][$status] ?? null;
        if ($nk && !empty($inst['created_by'])) {
            Notify::event([(int) $inst['created_by']], $nk[0], ['title' => $inst['title']],
                ['category' => 'result', 'level' => $nk[1], 'link' => 'sys_workflow/instances/view/' . $id, 'source' => 'sys_workflow', 'ref_type' => 'sys_workflow_instances', 'ref_id' => $id]);
        }
        $hook = (require APP_PATH . '/config/hooks.php')['wf:' . $inst['doc_type']] ?? null;
        if ($hook && is_callable($hook)) {
            try {
                $hook(self::inst($id), $status);
            } catch (\Throwable $e) {
                @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] WORKFLOW HOOK: ' . $e->getMessage() . "\n", FILE_APPEND);
            }
        }
    }

    // ------------------------------------------------------------------ engine
    private static function enter(array $inst, array $step, ?int $fromStepId): void
    {
        if (++self::$hops > self::MAX_HOPS) {
            self::fail($inst, t('wf.err.loop'));
            return;
        }
        $iid = (int) $inst['id'];
        $sid = (int) $step['id'];
        switch ($step['step_type']) {
            case 'start':
                self::log($iid, $sid, 'step', $step['name']);
                self::leave($inst, $step, 'next');
                break;

            case 'task':
                [$type, $aid] = [$step['assignee_type'], $step['assignee_id'] ? (int) $step['assignee_id'] : null];
                $probe = ['assignee_type' => $type, 'assignee_id' => $aid];
                if ($type === 'none' || !self::taskCandidates($probe, $inst)) {
                    self::fail($inst, t('wf.err.no_assignee', ['step' => $step['name']]));
                    return;
                }
                Repo::insert('sys_workflow_tasks', [
                    'instance_id' => $iid, 'step_id' => $sid, 'kind' => 'task', 'assignee_type' => $type, 'assignee_id' => $aid,
                    'status' => 'pending', 'created_at' => Repo::now(),
                ], false, false);
                Notify::event(self::taskCandidates($probe, $inst), 'nt.task_assigned', ['title' => $inst['title'], 'step' => $step['name']],
                    ['category' => 'task', 'level' => 'info', 'link' => 'sys_workflow/tasks', 'source' => 'sys_workflow', 'ref_type' => 'sys_workflow_instances', 'ref_id' => $iid]);
                self::log($iid, $sid, 'task_created', $step['name'] . ' → ' . ($type === 'requester' ? t('wf.assignee.requester') : Approvers::label($type, $aid)));
                break;

            case 'approval':
                $taskId = Repo::insert('sys_workflow_tasks', [
                    'instance_id' => $iid, 'step_id' => $sid, 'kind' => 'approval', 'assignee_type' => 'none',
                    'status' => 'pending', 'created_at' => Repo::now(),
                ], false, false);
                $payload = json_decode((string) $inst['payload'], true) ?: [];
                try {
                    $reqId = Approval::submit([
                        'doc_type' => $inst['doc_type'], 'doc_id' => $inst['doc_id'], 'title' => $inst['title'],
                        'amount' => (float) ($payload['amount'] ?? 0), 'node_id' => $inst['node_id'], 'note' => $step['name'],
                        'policy_id' => $step['policy_id'] ?: null, 'requester_id' => (int) $inst['created_by'],
                        'workflow_instance_id' => $iid, 'workflow_task_id' => $taskId,
                    ]);
                } catch (\RuntimeException $e) {
                    self::fail($inst, $e->getMessage());
                    return;
                }
                Repo::exec('UPDATE sys_workflow_tasks SET approval_request_id = ? WHERE id = ?', [$reqId, $taskId]);
                self::log($iid, $sid, 'approval_sent', $step['name'] . ' #' . $reqId);
                break;

            case 'condition':
                self::log($iid, $sid, 'step', $step['name']);
                self::leave($inst, $step, 'next');
                break;

            case 'parallel_split':
                self::log($iid, $sid, 'split', $step['name']);
                self::leave($inst, $step, 'next', true);
                break;

            case 'parallel_join':
                Repo::exec('INSERT IGNORE INTO sys_workflow_arrivals (instance_id, step_id, from_step_id) VALUES (?, ?, ?)', [$iid, $sid, $fromStepId ?? 0]);
                $arrived = (int) Repo::val('SELECT COUNT(*) FROM sys_workflow_arrivals WHERE instance_id = ? AND step_id = ?', [$iid, $sid]);
                $need = (int) Repo::val('SELECT COUNT(DISTINCT from_step_id) FROM sys_workflow_transitions WHERE to_step_id = ? AND deleted_at IS NULL', [$sid]);
                if ($arrived < $need) {
                    self::log($iid, $sid, 'join_wait', $arrived . '/' . $need);
                    break;
                }
                Repo::exec('DELETE FROM sys_workflow_arrivals WHERE instance_id = ? AND step_id = ?', [$iid, $sid]);
                self::log($iid, $sid, 'join', $step['name']);
                self::leave($inst, $step, 'next');
                break;

            case 'end':
                Repo::exec('UPDATE sys_workflow_instances SET reached_end = 1 WHERE id = ?', [$iid]);
                self::log($iid, $sid, 'step', $step['name']);
                break;
        }
    }

    /** Chon cac chuyen tiep di ra theo ket qua $action va dieu kien, roi vao buoc dich. $all = true cho parallel_split. */
    private static function leave(array $inst, array $step, string $action, bool $all = false): void
    {
        $inst = self::inst((int) $inst['id']);
        if (in_array($inst['status'], ['cancelled', 'rejected', 'completed', 'failed'], true)) {
            return;
        }
        $payload = json_decode((string) $inst['payload'], true) ?: [];
        $trs = Repo::all(
            "SELECT * FROM sys_workflow_transitions WHERE from_step_id = ? AND deleted_at IS NULL AND (action = ? OR (? = 'approve' AND action = 'next')) ORDER BY sort_order, id",
            [$step['id'], $action, $action]);
        $matched = [];
        $default = null;
        foreach ($trs as $t) {
            if ((int) $t['is_default']) {
                $default ??= $t;
                continue;
            }
            if ($t['condition_field'] === null || $t['condition_field'] === '' || self::evaluate($t, $payload)) {
                $matched[] = $t;
            }
        }
        $chosen = $all ? $matched : array_slice($matched, 0, 1);
        if (!$chosen && $default) {
            $chosen = [$default];
        }
        if (!$chosen) {
            if ($action === 'reject') {
                self::finishInstance($inst, 'rejected', $step['name'], null);
            } elseif ($action === 'revise') {
                Repo::exec("UPDATE sys_workflow_instances SET status = 'revision', updated_at = ? WHERE id = ?", [Repo::now(), $inst['id']]);
                self::log((int) $inst['id'], (int) $step['id'], 'revision', $step['name']);
            } else {
                self::fail($inst, t('wf.err.no_transition', ['step' => $step['name']]));
            }
            return;
        }
        foreach ($chosen as $t) {
            $next = Repo::find('sys_workflow_steps', (int) $t['to_step_id']);
            if (!$next) {
                self::fail($inst, t('wf.err.no_transition', ['step' => $step['name']]));
                return;
            }
            self::enter(self::inst((int) $inst['id']), $next, (int) $step['id']);
        }
    }

    /** Dieu kien tren payload: = != > >= < <= in contains. */
    public static function evaluate(array $t, array $payload): bool
    {
        $field = (string) $t['condition_field'];
        $v = $payload;
        foreach (explode('.', $field) as $k) {
            if (!is_array($v) || !array_key_exists($k, $v)) {
                $v = null;
                break;
            }
            $v = $v[$k];
        }
        $val = (string) $t['condition_value'];
        $left = is_scalar($v) ? (string) $v : json_encode($v);
        $num = is_numeric($left) && is_numeric($val);
        switch ($t['condition_op']) {
            case '=':
                return $num ? (float) $left == (float) $val : strcasecmp($left, $val) === 0;
            case '!=':
                return $num ? (float) $left != (float) $val : strcasecmp($left, $val) !== 0;
            case '>':
                return $num && (float) $left > (float) $val;
            case '>=':
                return $num && (float) $left >= (float) $val;
            case '<':
                return $num && (float) $left < (float) $val;
            case '<=':
                return $num && (float) $left <= (float) $val;
            case 'in':
                return in_array(mb_strtolower($left), array_map(fn($x) => mb_strtolower(trim($x)), explode(',', $val)), true);
            case 'contains':
                return $val !== '' && mb_stripos($left, $val) !== false;
        }
        return false;
    }

    private static function hasTransition(int $stepId, string $action): bool
    {
        return (bool) Repo::val('SELECT COUNT(*) FROM sys_workflow_transitions WHERE from_step_id = ? AND action = ? AND deleted_at IS NULL', [$stepId, $action]);
    }

    /** Hoan tat instance khi da toi buoc end va khong con viec cho; bao loi neu bi ket. */
    private static function tryFinish(int $instanceId): void
    {
        $inst = self::inst($instanceId);
        if ($inst['status'] !== 'running') {
            return;
        }
        $pending = (int) Repo::val("SELECT COUNT(*) FROM sys_workflow_tasks WHERE instance_id = ? AND status = 'pending'", [$instanceId]);
        if ($pending > 0) {
            return;
        }
        if ((int) $inst['reached_end']) {
            self::finishInstance($inst, 'completed');
        } else {
            self::fail($inst, t('wf.err.dead_end'));
        }
    }

    private static function fail(array $inst, string $msg): void
    {
        Repo::exec('UPDATE sys_workflow_instances SET last_error = ?, updated_at = ? WHERE id = ?', [mb_substr($msg, 0, 255), Repo::now(), $inst['id']]);
        $fresh = self::inst((int) $inst['id']);
        if (in_array($fresh['status'], ['running', 'revision'], true)) {
            self::finishInstance($fresh, 'failed', $msg);
            Repo::exec('UPDATE sys_workflow_instances SET last_error = ? WHERE id = ?', [mb_substr($msg, 0, 255), $inst['id']]);
        }
    }

    private static function inst(int $id): array
    {
        return Repo::one('SELECT * FROM sys_workflow_instances WHERE id = ?', [$id]) ?? [];
    }

    private static function log(int $instanceId, ?int $stepId, string $event, ?string $msg, ?int $userId = null): void
    {
        Repo::insert('sys_workflow_history', [
            'instance_id' => $instanceId, 'step_id' => $stepId, 'event' => $event, 'message' => $msg === null ? null : mb_substr($msg, 0, 500),
            'user_id' => $userId ?? Repo::uid(), 'created_at' => Repo::now(),
        ], false, false);
    }

    // ------------------------------------------------------------------ kiem tra thiet ke
    /** @return string[] danh sach loi (da dich); rong = hop le */
    public static function validate(int $workflowId): array
    {
        $err = [];
        $steps = Repo::all('SELECT * FROM sys_workflow_steps WHERE workflow_id = ? AND deleted_at IS NULL', [$workflowId]);
        $trs = Repo::all('SELECT * FROM sys_workflow_transitions WHERE workflow_id = ? AND deleted_at IS NULL', [$workflowId]);
        $by = array_column($steps, null, 'id');
        $out = [];
        $in = [];
        foreach ($trs as $t) {
            $out[$t['from_step_id']][] = $t;
            $in[$t['to_step_id']][] = $t;
            if (!isset($by[$t['from_step_id']]) || !isset($by[$t['to_step_id']])) {
                $err[] = t('wf.v.bad_transition');
            }
            if (($t['condition_field'] ?? '') !== '' && !in_array($t['condition_op'], ['=', '!=', '>', '>=', '<', '<=', 'in', 'contains'], true)) {
                $err[] = t('wf.v.bad_condition', ['field' => $t['condition_field']]);
            }
        }
        $starts = array_filter($steps, fn($s) => $s['step_type'] === 'start');
        $ends = array_filter($steps, fn($s) => $s['step_type'] === 'end');
        if (count($starts) !== 1) {
            $err[] = t('wf.v.one_start');
        }
        if (!$ends) {
            $err[] = t('wf.v.need_end');
        }
        foreach ($steps as $s) {
            $o = $out[$s['id']] ?? [];
            $i = $in[$s['id']] ?? [];
            $n = $s['name'];
            switch ($s['step_type']) {
                case 'start':
                    if ($i) {
                        $err[] = t('wf.v.start_incoming', ['step' => $n]);
                    }
                    if (!$o) {
                        $err[] = t('wf.v.no_outgoing', ['step' => $n]);
                    }
                    break;
                case 'end':
                    if ($o) {
                        $err[] = t('wf.v.end_outgoing', ['step' => $n]);
                    }
                    break;
                case 'task':
                    if ($s['assignee_type'] === 'none' || ($s['assignee_type'] !== 'requester' && !$s['assignee_id'])) {
                        $err[] = t('wf.v.need_assignee', ['step' => $n]);
                    }
                    if (!array_filter($o, fn($t) => in_array($t['action'], ['next'], true))) {
                        $err[] = t('wf.v.no_outgoing', ['step' => $n]);
                    }
                    break;
                case 'approval':
                    if (!array_filter($o, fn($t) => in_array($t['action'], ['approve', 'next'], true))) {
                        $err[] = t('wf.v.need_approve', ['step' => $n]);
                    }
                    if ($s['policy_id'] && !Repo::find('sys_approval_policies', (int) $s['policy_id'])) {
                        $err[] = t('wf.v.bad_policy', ['step' => $n]);
                    }
                    break;
                case 'condition':
                    $defaults = array_filter($o, fn($t) => (int) $t['is_default']);
                    $cond = array_filter($o, fn($t) => !(int) $t['is_default'] && ($t['condition_field'] ?? '') !== '');
                    if (count($o) < 2 || !$cond) {
                        $err[] = t('wf.v.condition_branches', ['step' => $n]);
                    }
                    if (count($defaults) > 1) {
                        $err[] = t('wf.v.one_default', ['step' => $n]);
                    }
                    break;
                case 'parallel_split':
                    if (count($o) < 2) {
                        $err[] = t('wf.v.split_branches', ['step' => $n]);
                    }
                    break;
                case 'parallel_join':
                    if (count(array_unique(array_column($i, 'from_step_id'))) < 2 || !$o) {
                        $err[] = t('wf.v.join_branches', ['step' => $n]);
                    }
                    break;
            }
            if ($s['step_type'] !== 'start' && !$i) {
                $err[] = t('wf.v.unreachable', ['step' => $n]);
            }
            if (!in_array($s['step_type'], ['end'], true) && !$o && $s['step_type'] !== 'start') {
                $err[] = t('wf.v.no_outgoing', ['step' => $n]);
            }
        }
        // kha nang den tu buoc start
        if (count($starts) === 1) {
            $seen = [];
            $queue = [array_values($starts)[0]['id']];
            while ($queue) {
                $cur = array_pop($queue);
                if (isset($seen[$cur])) {
                    continue;
                }
                $seen[$cur] = true;
                foreach ($out[$cur] ?? [] as $t) {
                    $queue[] = $t['to_step_id'];
                }
            }
            foreach ($steps as $s) {
                if (!isset($seen[$s['id']]) && ($in[$s['id']] ?? [])) {
                    $err[] = t('wf.v.unreachable', ['step' => $s['name']]);
                }
            }
            if ($ends && !array_filter($ends, fn($e) => isset($seen[$e['id']]))) {
                $err[] = t('wf.v.end_unreachable');
            }
        }
        return array_values(array_unique($err));
    }
}
