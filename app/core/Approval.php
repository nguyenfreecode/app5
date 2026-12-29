<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Dich vu phe duyet dung chung (sys_approval).
 *
 * Module nghiep vu goi:
 *   $id = Approval::submit(['doc_type' => 'bsn001.products', 'doc_id' => 12, 'title' => '...', 'amount' => 5000000, 'node_id' => 4]);
 *   $st = Approval::status('bsn001.products', 12);          // trang thai moi nhat cua chung tu
 * Khi ket thuc, hook trong app/config/hooks.php duoc goi voi (array $request, 'approved'|'rejected'|'revision'|'cancelled').
 * Cac ham nem \RuntimeException (thong bao da dich) khi vi pham quy tac nghiep vu.
 */
final class Approval
{
    // ------------------------------------------------------------------ chinh sach
    /** Chinh sach hieu luc cho loai chung tu + node: uu tien chinh sach gan node nhat. */
    public static function resolvePolicy(string $docType, ?int $nodeId): ?array
    {
        $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ?', [$nodeId]) : '';
        $best = null;
        $bestLen = -1;
        foreach (Repo::all("SELECT p.*, n.path AS node_path FROM sys_approval_policies p LEFT JOIN sys_org_nodes n ON n.id = p.node_id
                             WHERE p.doc_type = ? AND p.status = 'active' AND p.deleted_at IS NULL", [$docType]) as $p) {
            if ($p['node_id'] === null) {
                $len = 0;
            } elseif ($path !== '' && str_starts_with($path, (string) $p['node_path'])) {
                $len = strlen((string) $p['node_path']);
            } else {
                continue;
            }
            if ($len > $bestLen) {
                $best = $p;
                $bestLen = $len;
            }
        }
        return $best;
    }

    /** Cac cap ap dung theo so tien, sap theo level_no. */
    public static function applicableLevels(int $policyId, float $amount): array
    {
        return Repo::all('SELECT * FROM sys_approval_policy_levels WHERE policy_id = ? AND deleted_at IS NULL AND (amount_min IS NULL OR ? >= amount_min) ORDER BY level_no, id', [$policyId, $amount]);
    }

    // ------------------------------------------------------------------ gui
    /** @param array{doc_type:string,doc_id?:int,title:string,amount?:float|int|string,node_id?:?int,note?:?string,policy_id?:?int,requester_id?:?int,workflow_instance_id?:?int,workflow_task_id?:?int} $doc */
    public static function submit(array $doc): int
    {
        return Repo::tx(function () use ($doc): int {
            $nodeId = !empty($doc['node_id']) ? (int) $doc['node_id'] : null;
            $policy = !empty($doc['policy_id'])
                ? Repo::find('sys_approval_policies', (int) $doc['policy_id'])
                : self::resolvePolicy((string) $doc['doc_type'], $nodeId);
            if (!$policy || $policy['status'] !== 'active') {
                throw new \RuntimeException(t('ap.err.no_policy', ['doc' => $doc['doc_type']]));
            }
            $amount = (float) ($doc['amount'] ?? 0);
            $requester = (int) ($doc['requester_id'] ?? Repo::uid());
            $levels = self::applicableLevels((int) $policy['id'], $amount);
            self::assertApprovers($levels, $policy, $requester, $nodeId);

            $id = Repo::insert('sys_approval_requests', [
                'doc_type' => $doc['doc_type'], 'doc_id' => (int) ($doc['doc_id'] ?? 0), 'title' => mb_substr((string) $doc['title'], 0, 250),
                'amount' => $amount, 'note' => $doc['note'] ?? null, 'node_id' => $nodeId, 'policy_id' => $policy['id'],
                'requester_id' => $requester, 'status' => 'pending', 'round' => 1,
                'workflow_instance_id' => $doc['workflow_instance_id'] ?? null, 'workflow_task_id' => $doc['workflow_task_id'] ?? null,
            ], true, false);
            self::history($id, 1, null, null, 'submit', $requester, null);
            self::startRound($id);
            return $id;
        });
    }

    /** Kiem tra moi cap deu co nguoi duyet hop le. */
    private static function assertApprovers(array $levels, array $policy, int $requester, ?int $nodeId): void
    {
        foreach ($levels as $l) {
            $c = Approvers::candidates($l['approver_type'], (int) $l['approver_id'], $nodeId);
            if (!(int) $policy['allow_self_approve']) {
                $c = array_values(array_diff($c, [$requester]));
            }
            if (!$c) {
                throw new \RuntimeException(t('ap.err.level_no_approver', ['level' => $l['level_no'] . ' - ' . $l['name']]));
            }
        }
    }

    /** Tao cac cap cua vong hien tai va kich hoat cap dau tien (hoac tu duyet neu khong co cap nao). */
    private static function startRound(int $requestId): void
    {
        $req = Repo::find('sys_approval_requests', $requestId);
        $policy = Repo::find('sys_approval_policies', (int) $req['policy_id'], true);
        $levels = self::applicableLevels((int) $req['policy_id'], (float) $req['amount']);
        if (!$levels) {
            self::history($requestId, (int) $req['round'], null, null, 'auto_approve', null, null);
            self::finish($requestId, 'approved');
            return;
        }
        $first = null;
        foreach ($levels as $l) {
            $rid = Repo::insert('sys_approval_request_levels', [
                'request_id' => $requestId, 'round' => $req['round'], 'level_no' => $l['level_no'], 'name' => $l['name'],
                'approver_type' => $l['approver_type'], 'approver_id' => $l['approver_id'], 'mode' => $l['mode'],
                'required_count' => 1, 'status' => 'waiting',
            ], false, false);
            $first ??= $rid;
        }
        self::activateLevel($requestId, $first, $policy);
    }

    private static function activateLevel(int $requestId, int $levelRowId, ?array $policy = null): void
    {
        $req = Repo::find('sys_approval_requests', $requestId);
        $lv = Repo::one('SELECT * FROM sys_approval_request_levels WHERE id = ?', [$levelRowId]);
        $policy ??= Repo::find('sys_approval_policies', (int) $req['policy_id'], true);
        $need = 1;
        if ($lv['mode'] === 'all') {
            $c = Approvers::candidates($lv['approver_type'], (int) $lv['approver_id'], $req['node_id'] ? (int) $req['node_id'] : null);
            if (!(int) ($policy['allow_self_approve'] ?? 0)) {
                $c = array_values(array_diff($c, [(int) $req['requester_id']]));
            }
            $need = max(1, count($c));
        }
        Repo::exec("UPDATE sys_approval_request_levels SET status = 'pending', required_count = ? WHERE id = ?", [$need, $levelRowId]);
        Repo::exec('UPDATE sys_approval_requests SET current_level = ?, updated_at = ? WHERE id = ?', [$lv['level_no'], Repo::now(), $requestId]);
        // thong bao cho nguoi duyet cua cap nay
        $who = Approvers::candidates($lv['approver_type'], (int) $lv['approver_id'], $req['node_id'] ? (int) $req['node_id'] : null);
        if (!(int) ($policy['allow_self_approve'] ?? 0)) {
            $who = array_values(array_diff($who, [(int) $req['requester_id']]));
        }
        Notify::event($who, 'nt.approval_request', ['title' => $req['title'], 'level' => $lv['name'], 'amount' => Format::number($req['amount'])],
            ['category' => 'approval', 'level' => 'warning', 'link' => 'sys_approval/requests/view/' . $requestId, 'source' => 'sys_approval', 'ref_type' => 'sys_approval_requests', 'ref_id' => $requestId]);
    }

    // ------------------------------------------------------------------ xu ly
    /** Duyet / tu choi / yeu cau chinh sua. @param string $action approve|reject|revise */
    public static function act(int $requestId, string $action, string $comment, int $userId): void
    {
        if (!in_array($action, ['approve', 'reject', 'revise'], true)) {
            throw new \RuntimeException(t('msg.invalid_value'));
        }
        Repo::tx(function () use ($requestId, $action, $comment, $userId) {
            $req = Repo::one('SELECT * FROM sys_approval_requests WHERE id = ? FOR UPDATE', [$requestId]);
            if (!$req || $req['status'] !== 'pending') {
                throw new \RuntimeException(t('ap.err.not_pending'));
            }
            $lv = Repo::one("SELECT * FROM sys_approval_request_levels WHERE request_id = ? AND round = ? AND status = 'pending' ORDER BY level_no LIMIT 1", [$requestId, $req['round']]);
            if (!$lv) {
                throw new \RuntimeException(t('ap.err.not_pending'));
            }
            $policy = Repo::find('sys_approval_policies', (int) $req['policy_id'], true);
            if ((int) $req['requester_id'] === $userId && !(int) ($policy['allow_self_approve'] ?? 0)) {
                throw new \RuntimeException(t('ap.err.no_self_approve'));
            }
            if (!Approvers::isCandidate($userId, $lv['approver_type'], (int) $lv['approver_id'], $req['node_id'] ? (int) $req['node_id'] : null)) {
                throw new \RuntimeException(t('ap.err.not_approver'));
            }
            if (Repo::val("SELECT COUNT(*) FROM sys_approval_history WHERE level_id = ? AND user_id = ? AND action = 'approve'", [$lv['id'], $userId])) {
                throw new \RuntimeException(t('ap.err.already_voted'));
            }
            $comment = trim($comment);
            if ($action !== 'approve' && $comment === '') {
                throw new \RuntimeException(t('ap.err.comment_required'));
            }
            self::history($requestId, (int) $req['round'], (int) $lv['id'], (int) $lv['level_no'], $action, $userId, $comment);

            if ($action === 'approve') {
                $votes = (int) Repo::val("SELECT COUNT(DISTINCT user_id) FROM sys_approval_history WHERE level_id = ? AND action = 'approve'", [$lv['id']]);
                if ($votes < (int) $lv['required_count']) {
                    return;     // che do 'all': cho du nguoi
                }
                Repo::exec("UPDATE sys_approval_request_levels SET status = 'approved', completed_at = ? WHERE id = ?", [Repo::now(), $lv['id']]);
                $next = Repo::one("SELECT * FROM sys_approval_request_levels WHERE request_id = ? AND round = ? AND status = 'waiting' ORDER BY level_no LIMIT 1", [$requestId, $req['round']]);
                if ($next) {
                    self::activateLevel($requestId, (int) $next['id'], $policy);
                } else {
                    self::finish($requestId, 'approved');
                }
                return;
            }
            $status = $action === 'reject' ? 'rejected' : 'revision';
            Repo::exec('UPDATE sys_approval_request_levels SET status = ?, completed_at = ? WHERE id = ?', [$status, Repo::now(), $lv['id']]);
            Repo::exec("UPDATE sys_approval_request_levels SET status = 'cancelled', completed_at = ? WHERE request_id = ? AND round = ? AND status = 'waiting'", [Repo::now(), $requestId, $req['round']]);
            self::finish($requestId, $status);
        });
    }

    /** Nguoi gui sua lai va gui lai sau khi bi yeu cau chinh sua (tang round, chay lai tu cap dau). */
    public static function resubmit(int $requestId, array $changes, int $userId, bool $force = false): void
    {
        Repo::tx(function () use ($requestId, $changes, $userId, $force) {
            $req = Repo::one('SELECT * FROM sys_approval_requests WHERE id = ? FOR UPDATE', [$requestId]);
            if (!$req || $req['status'] !== 'revision') {
                throw new \RuntimeException(t('ap.err.not_revision'));
            }
            if (!$force && (int) $req['requester_id'] !== $userId) {
                throw new \RuntimeException(t('ap.err.only_requester'));
            }
            $data = ['status' => 'pending', 'round' => (int) $req['round'] + 1, 'finished_at' => null, 'current_level' => null];
            foreach (['title', 'amount', 'note'] as $k) {
                if (array_key_exists($k, $changes)) {
                    $data[$k] = $changes[$k];
                }
            }
            $nodeId = $req['node_id'] ? (int) $req['node_id'] : null;
            $policy = Repo::find('sys_approval_policies', (int) $req['policy_id'], true);
            $levels = self::applicableLevels((int) $req['policy_id'], (float) ($data['amount'] ?? $req['amount']));
            self::assertApprovers($levels, $policy ?? ['allow_self_approve' => 0], (int) $req['requester_id'], $nodeId);
            Repo::update('sys_approval_requests', $requestId, $data, true, false);
            self::history($requestId, (int) $data['round'], null, null, 'resubmit', $userId, $changes['comment'] ?? null);
            if ($req['workflow_instance_id']) {
                Workflow::onApprovalResubmit((int) $req['workflow_instance_id']);
            }
            self::startRound($requestId);
        });
    }

    /** Huy yeu cau (nguoi gui, hoac nguoi co quyen xoa khi $force). $fromWorkflow tranh vong lap khi workflow bi huy. */
    public static function cancel(int $requestId, int $userId, bool $force = false, bool $fromWorkflow = false): void
    {
        Repo::tx(function () use ($requestId, $userId, $force, $fromWorkflow) {
            $req = Repo::one('SELECT * FROM sys_approval_requests WHERE id = ? FOR UPDATE', [$requestId]);
            if (!$req || !in_array($req['status'], ['pending', 'revision'], true)) {
                throw new \RuntimeException(t('ap.err.not_pending'));
            }
            if (!$force && (int) $req['requester_id'] !== $userId) {
                throw new \RuntimeException(t('ap.err.only_requester'));
            }
            Repo::exec("UPDATE sys_approval_request_levels SET status = 'cancelled', completed_at = ? WHERE request_id = ? AND round = ? AND status IN ('waiting','pending')", [Repo::now(), $requestId, $req['round']]);
            self::history($requestId, (int) $req['round'], null, null, 'cancel', $userId, null);
            self::finish($requestId, 'cancelled', $fromWorkflow);
        });
    }

    private static function finish(int $requestId, string $result, bool $skipWorkflow = false): void
    {
        $data = ['status' => $result, 'current_level' => null];
        if ($result !== 'revision') {
            $data['finished_at'] = Repo::now();
        }
        Repo::update('sys_approval_requests', $requestId, $data, true, false);
        $req = Repo::find('sys_approval_requests', $requestId);
        // thong bao ket qua cho nguoi gui (yeu cau thuoc workflow: bo qua thong bao 'da duyet' vi quy trinh tiep tuc)
        $nk = ['approved' => ['nt.req_approved', 'success'], 'rejected' => ['nt.req_rejected', 'danger'], 'revision' => ['nt.req_revision', 'warning']][$result] ?? null;
        if ($nk && !($result === 'approved' && $req['workflow_task_id'])) {
            Notify::event([(int) $req['requester_id']], $nk[0], ['title' => $req['title']],
                ['category' => 'result', 'level' => $nk[1], 'link' => 'sys_approval/requests/view/' . $requestId, 'source' => 'sys_approval', 'ref_type' => 'sys_approval_requests', 'ref_id' => $requestId]);
        }
        // 1) hook cua module nghiep vu
        $hook = (require APP_PATH . '/config/hooks.php')[$req['doc_type']] ?? null;
        if ($hook && is_callable($hook)) {
            try {
                $hook($req, $result);
            } catch (\Throwable $e) {
                @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] APPROVAL HOOK: ' . $e->getMessage() . "\n", FILE_APPEND);
            }
        }
        // 2) bao cho Workflow neu yeu cau thuoc mot buoc approval
        if (!$skipWorkflow && $req['workflow_task_id']) {
            Workflow::onApprovalResult($req, $result);
        }
    }

    private static function history(int $requestId, int $round, ?int $levelId, ?int $levelNo, string $action, ?int $userId, ?string $comment): void
    {
        Repo::insert('sys_approval_history', [
            'request_id' => $requestId, 'round' => $round, 'level_id' => $levelId, 'level_no' => $levelNo, 'action' => $action,
            'user_id' => $userId, 'comment' => $comment === null || $comment === '' ? null : mb_substr($comment, 0, 500), 'created_at' => Repo::now(),
        ], false, false);
    }

    // ------------------------------------------------------------------ truy van
    /** Yeu cau moi nhat cua mot chung tu (de module nghiep vu hien thi trang thai). */
    public static function status(string $docType, int $docId): ?array
    {
        return Repo::one('SELECT * FROM sys_approval_requests WHERE doc_type = ? AND doc_id = ? ORDER BY id DESC LIMIT 1', [$docType, $docId]);
    }

    /** Cac yeu cau dang cho $userId duyet: [['request' => row, 'level' => row], ...] */
    public static function inbox(int $userId): array
    {
        $rows = Repo::all(
            "SELECT r.*, l.id AS lv_id, l.level_no AS lv_no, l.name AS lv_name, l.approver_type, l.approver_id, l.mode, l.required_count,
                    p.allow_self_approve
               FROM sys_approval_request_levels l
               JOIN sys_approval_requests r ON r.id = l.request_id AND r.round = l.round AND r.status = 'pending'
          LEFT JOIN sys_approval_policies p ON p.id = r.policy_id
              WHERE l.status = 'pending' ORDER BY r.id LIMIT 1000");
        $cache = [];
        $out = [];
        foreach ($rows as $r) {
            if ((int) $r['requester_id'] === $userId && !(int) $r['allow_self_approve']) {
                continue;
            }
            $key = $r['approver_type'] . ':' . $r['approver_id'] . ':' . ($r['node_id'] ?? 0);
            $cache[$key] ??= Approvers::candidates($r['approver_type'], (int) $r['approver_id'], $r['node_id'] ? (int) $r['node_id'] : null);
            if (!in_array($userId, $cache[$key], true)) {
                continue;
            }
            if (Repo::val("SELECT COUNT(*) FROM sys_approval_history WHERE level_id = ? AND user_id = ? AND action = 'approve'", [$r['lv_id'], $userId])) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }
}
