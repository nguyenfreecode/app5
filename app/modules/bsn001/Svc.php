<?php
declare(strict_types=1);

namespace App\Modules\Bsn001;

use App\Core\Approval;
use App\Core\Repo;
use App\Core\Workflow;

/** Nghiep vu San pham: cau hinh duyet theo don vi, gui duyet (khong duyet / phe duyet / quy trinh), hook ket qua. */
final class Svc
{
    public const DOC = 'bsn001.products';

    public static function setting(string $key, string $default = ''): string
    {
        $v = Repo::val('SELECT setting_value FROM bsn001settings WHERE setting_key = ?', [$key]);
        return $v === null || $v === false ? $default : (string) $v;
    }

    public static function setSetting(string $key, string $value): void
    {
        Repo::exec('INSERT INTO bsn001settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
    }

    /** Co can phe duyet cho san pham thuoc don vi nay khong? @return array{0:bool,1:?int} [can duyet, node cau hinh nguon (null = mac dinh)] */
    public static function requireApproval(int $nodeId): array
    {
        $row = Repo::one('SELECT s.require_approval, s.node_id FROM bsn001node_settings s JOIN sys_org_nodes n ON n.id = s.node_id
                          JOIN sys_org_nodes me ON me.id = ? AND me.path LIKE CONCAT(n.path, \'%\')
                          ORDER BY LENGTH(n.path) DESC LIMIT 1', [$nodeId]);
        if ($row) {
            return [(bool) $row['require_approval'], (int) $row['node_id']];
        }
        return [self::setting('default_require_approval', '1') === '1', null];
    }

    /** Cach xu ly se dung khi gui: none | approval | workflow. */
    public static function modeFor(int $nodeId): string
    {
        if (!self::requireApproval($nodeId)[0]) {
            return 'none';
        }
        return self::setting('use_workflow', '1') === '1' && Workflow::resolve(self::DOC, $nodeId) ? 'workflow' : 'approval';
    }

    /** Gui duyet: tra ve cach xu ly da dung. */
    public static function submit(array $p, int $userId): string
    {
        $mode = self::modeFor((int) $p['node_id']);
        Repo::tx(function () use ($p, $mode, $userId) {
            $now = Repo::now();
            if ($mode === 'none') {
                Repo::update('bsn001products', (int) $p['id'], ['status' => 'approved', 'approval_mode' => 'none', 'submitted_at' => $now, 'finished_at' => $now]);
                return;
            }
            $doc = ['doc_type' => self::DOC, 'doc_id' => (int) $p['id'], 'title' => $p['code'] . ' - ' . $p['name'], 'node_id' => (int) $p['node_id']];
            Repo::update('bsn001products', (int) $p['id'], ['status' => 'pending', 'approval_mode' => $mode, 'submitted_at' => $now, 'finished_at' => null]);
            if ($mode === 'workflow') {
                Workflow::start($doc + ['payload' => ['amount' => (float) $p['price'], 'price' => (float) $p['price'], 'category' => (string) $p['category']]]);
            } else {
                Approval::submit($doc + ['amount' => (float) $p['price'], 'requester_id' => $userId]);
            }
        });
        return $mode;
    }

    /** Yeu cau phe duyet moi nhat cua san pham (kem ma/phien ban quy trinh neu co). */
    public static function request(int $productId): ?array
    {
        return Repo::one('SELECT r.*, p.code AS policy_code, p.name AS policy_name, w.code AS wf_code, w.name AS wf_name, w.version AS wf_version
                            FROM sys_approval_requests r LEFT JOIN sys_approval_policies p ON p.id = r.policy_id
                            LEFT JOIN sys_workflow_instances wi ON wi.id = r.workflow_instance_id LEFT JOIN sys_workflow_workflows w ON w.id = wi.workflow_id
                           WHERE r.doc_type = ? AND r.doc_id = ? ORDER BY r.id DESC LIMIT 1', [self::DOC, $productId]);
    }

    public static function instance(int $productId): ?array
    {
        return Repo::one('SELECT i.*, w.code AS wf_code, w.name AS wf_name, w.version AS wf_version FROM sys_workflow_instances i JOIN sys_workflow_workflows w ON w.id = i.workflow_id
                           WHERE i.doc_type = ? AND i.doc_id = ? ORDER BY i.id DESC LIMIT 1', [self::DOC, $productId]);
    }

    // ------------------------------------------------------------------ hook (app/config/hooks.php)
    private static function setStatus(int $id, string $status): void
    {
        $fin = in_array($status, ['approved', 'rejected', 'cancelled'], true) ? Repo::now() : null;
        Repo::exec('UPDATE bsn001products SET status = ?, finished_at = ?, updated_at = ? WHERE id = ? AND deleted_at IS NULL', [$status, $fin, Repo::now(), $id]);
    }

    /** Ket qua cua mot yeu cau phe duyet. Neu yeu cau nam trong quy trinh thi chi "yeu cau chinh sua" duoc xu ly o day. */
    public static function onApproval(array $req, string $result): void
    {
        $id = (int) $req['doc_id'];
        if (!empty($req['workflow_instance_id'])) {
            if ($result === 'revision') {
                self::setStatus($id, 'revision');
            }
            return;
        }
        self::setStatus($id, $result);
    }

    /** Ket thuc quy trinh: completed | rejected | cancelled | failed. */
    public static function onWorkflow(array $inst, string $result): void
    {
        $map = ['completed' => 'approved', 'rejected' => 'rejected', 'cancelled' => 'cancelled', 'failed' => 'draft'];
        if (isset($map[$result])) {
            self::setStatus((int) $inst['doc_id'], $map[$result]);
        }
    }
}
