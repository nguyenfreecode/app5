<?php
/**
 * Dataset bao cao (sys018). Mau bao cao KHONG chua SQL tu do: chi chon truong/loc/nhom/thong ke tren cac dataset khai bao o day.
 *  label   : khoa dich            perm : quyen xem du lieu goc ('' = quyen xem nam trong 'visible' / tung phan cua 'overview')
 *  from    : chuoi SQL (bang chinh alias t, co the JOIN them) HOAC fn(uid): [sql, bind]
 *  where   : dieu kien co dinh      visible : fn(uid): [sql, bind] (hoac ten nguon trong app/config/search.php de dung lai quy tac xem cua module)
 *  order   : ORDER BY mac dinh khi liet ke chi tiet
 *  fields  : ma => [label, expr, type text|enum|number|date, (options)]   expr dung alias bang cua from
 * Module nghiep vu moi: them 1 dataset (nho dung quy tac xem cua module) la bao cao duoc phan quyen dung nhu cac module khac.
 */
$ym = fn(string $col) => "DATE_FORMAT($col, '%Y-%m')";
$nodeJoin = ' LEFT JOIN sys002nodes n ON n.id = t.node_id';
return [
    'users' => [
        'label' => 'rpt.ds.users', 'icon' => 'bi-person-badge', 'perm' => 'sys003.users.view', 'from' => 'sys003users t', 'where' => 't.deleted_at IS NULL', 'visible' => 'users', 'order' => 't.id DESC',
        'fields' => [
            'username' => ['rpt.f.username', 't.username', 'text'],
            'full_name' => ['rpt.f.full_name', 't.full_name', 'text'],
            'employee_code' => ['rpt.f.employee_code', 't.employee_code', 'text'],
            'email' => ['rpt.f.email', 't.email', 'text'],
            'status' => ['rpt.f.status', 't.status', 'enum', ['active', 'locked']],
            'last_login_at' => ['rpt.f.last_login_at', 't.last_login_at', 'date'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'nodes' => [
        'label' => 'rpt.ds.nodes', 'icon' => 'bi-building', 'perm' => 'sys002.nodes.view', 'from' => 'sys002nodes t', 'where' => 't.deleted_at IS NULL', 'visible' => 'nodes', 'order' => 't.path',
        'fields' => [
            'code' => ['rpt.f.code', 't.code', 'text'],
            'name' => ['rpt.f.name', 't.name', 'text'],
            'node_type' => ['rpt.f.node_type', 't.node_type', 'enum', ['company', 'branch', 'department', 'group']],
            'level' => ['rpt.f.level', 't.level', 'number'],
            'status' => ['rpt.f.status', 't.status', 'enum', ['active', 'inactive']],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'documents' => [
        'label' => 'rpt.ds.documents', 'icon' => 'bi-journal-text', 'perm' => '', 'from' => 'sys011documents t' . $nodeJoin . ' LEFT JOIN sys003users o ON o.id = t.owner_id', 'where' => 't.deleted_at IS NULL', 'visible' => 'documents', 'order' => 't.id DESC',
        'fields' => [
            'doc_no' => ['rpt.f.doc_no', 't.doc_no', 'text'],
            'title' => ['rpt.f.title', 't.title', 'text'],
            'status' => ['rpt.f.status', 't.status', 'enum', ['draft', 'in_review', 'approved', 'archived']],
            'confidentiality' => ['rpt.f.confidentiality', 't.confidentiality', 'enum', ['public', 'internal', 'confidential']],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'owner' => ['rpt.f.owner', 'o.username', 'text'],
            'version_count' => ['rpt.f.version_count', 't.version_count', 'number'],
            'effective_date' => ['rpt.f.effective_date', 't.effective_date', 'date'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'files' => [
        'label' => 'rpt.ds.files', 'icon' => 'bi-paperclip', 'perm' => '', 'from' => 'sys010files t' . $nodeJoin . ' LEFT JOIN sys003users o ON o.id = t.owner_id', 'where' => 't.deleted_at IS NULL', 'visible' => 'files', 'order' => 't.id DESC',
        'fields' => [
            'original_name' => ['rpt.f.file_name', 't.original_name', 'text'],
            'ext' => ['rpt.f.ext', 't.ext', 'text'],
            'mime' => ['rpt.f.mime', 't.mime', 'text'],
            'size' => ['rpt.f.size', 't.size', 'number'],
            'visibility' => ['rpt.f.visibility', 't.visibility', 'enum', ['private', 'node', 'all']],
            'download_count' => ['rpt.f.download_count', 't.download_count', 'number'],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'owner' => ['rpt.f.owner', 'o.username', 'text'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'requests' => [
        'label' => 'rpt.ds.requests', 'icon' => 'bi-check2-square', 'perm' => '', 'from' => 'sys007requests t' . $nodeJoin . ' LEFT JOIN sys003users r ON r.id = t.requester_id', 'where' => '1=1', 'visible' => 'requests', 'order' => 't.id DESC',
        'fields' => [
            'doc_type' => ['rpt.f.doc_type', 't.doc_type', 'text'],
            'title' => ['rpt.f.title', 't.title', 'text'],
            'amount' => ['rpt.f.amount', 't.amount', 'number'],
            'status' => ['rpt.f.status', 't.status', 'enum', ['pending', 'approved', 'rejected', 'revision', 'cancelled']],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'requester' => ['rpt.f.requester', 'r.username', 'text'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'finished_at' => ['rpt.f.finished_at', 't.finished_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'instances' => [
        'label' => 'rpt.ds.instances', 'icon' => 'bi-bezier2', 'perm' => '', 'from' => 'sys006instances t' . $nodeJoin, 'where' => '1=1', 'visible' => 'instances', 'order' => 't.id DESC',
        'fields' => [
            'doc_type' => ['rpt.f.doc_type', 't.doc_type', 'text'],
            'title' => ['rpt.f.title', 't.title', 'text'],
            'status' => ['rpt.f.status', 't.status', 'enum', ['running', 'completed', 'rejected', 'cancelled', 'revision', 'failed']],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'finished_at' => ['rpt.f.finished_at', 't.finished_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'issued' => [
        'label' => 'rpt.ds.issued', 'icon' => 'bi-hash', 'perm' => 'sys009.issued.view', 'from' => 'sys009issued t' . $nodeJoin . ' LEFT JOIN sys003users u ON u.id = t.issued_by', 'where' => '1=1', 'visible' => 'issued', 'order' => 't.id DESC',
        'fields' => [
            'code' => ['rpt.f.code', 't.code', 'text'],
            'doc_type' => ['rpt.f.doc_type', 't.doc_type', 'text'],
            'period_key' => ['rpt.f.period', 't.period_key', 'text'],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'issued_by' => ['rpt.f.issued_by', 'u.username', 'text'],
            'issued_at' => ['rpt.f.issued_at', 't.issued_at', 'date'],
            'issued_ym' => ['rpt.f.issued_ym', $ym('t.issued_at'), 'text'],
        ],
    ],
    'oplogs' => [
        'label' => 'rpt.ds.oplogs', 'icon' => 'bi-activity', 'perm' => 'sys005.operations.view', 'from' => 'sys005operation_logs t', 'where' => '1=1', 'visible' => fn(int $uid) => ['1=1', []], 'order' => 't.id DESC',
        'fields' => [
            'username' => ['rpt.f.username', 't.username', 'text'],
            'module' => ['rpt.f.module', 't.module', 'text'],
            'operation_type' => ['rpt.f.operation_type', 't.operation_type', 'enum', ['login', 'logout', 'login_failed', 'view', 'create', 'update', 'delete', 'restore', 'approve', 'lock', 'unlock', 'reset_password', 'other']],
            'description' => ['rpt.f.description', 't.description', 'text'],
            'ip' => ['rpt.f.ip', 't.ip', 'text'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'created_day' => ['rpt.f.created_day', 'DATE(t.created_at)', 'date'],
            'created_ym' => ['rpt.f.created_ym', $ym('t.created_at'), 'text'],
        ],
    ],
    'incidents' => [
        'label' => 'rpt.ds.incidents', 'icon' => 'bi-exclamation-octagon', 'perm' => 'sys015.incidents.view', 'from' => 'sys015incidents t', 'where' => 't.deleted_at IS NULL', 'visible' => fn(int $uid) => ['1=1', []], 'order' => 't.id DESC',
        'fields' => [
            'check_code' => ['rpt.f.check', 't.check_code', 'text'],
            'severity' => ['rpt.f.severity', 't.severity', 'enum', ['warning', 'critical']],
            'status' => ['rpt.f.status', 't.status', 'enum', ['open', 'acknowledged', 'resolved']],
            'message' => ['rpt.f.description', 't.message', 'text'],
            'opened_at' => ['rpt.f.opened_at', 't.opened_at', 'date'],
            'resolved_at' => ['rpt.f.resolved_at', 't.resolved_at', 'date'],
            'opened_ym' => ['rpt.f.opened_ym', $ym('t.opened_at'), 'text'],
        ],
    ],
    // Tong hop xuyen module: gop yeu cau phe duyet, quy trinh, tai lieu, tap tin, so da cap; moi phan ap dung dung quy tac xem cua module do.
    'overview' => [
        'label' => 'rpt.ds.overview', 'icon' => 'bi-diagram-3', 'perm' => '', 'where' => '1=1', 'order' => 't.created_at DESC',
        'from' => function (int $uid): array {
            $parts = [
                'requests' => ['sys007requests', 't.status', 't.created_at', 't.node_id', ''],
                'instances' => ['sys006instances', 't.status', 't.created_at', 't.node_id', ''],
                'documents' => ['sys011documents', 't.status', 't.created_at', 't.node_id', 't.deleted_at IS NULL'],
                'files' => ['sys010files', "t.visibility", 't.created_at', 't.node_id', 't.deleted_at IS NULL'],
                'issued' => ['sys009issued', "'issued'", 't.issued_at', 't.node_id', ''],
            ];
            $search = \App\Core\Search\Search::config();
            $sql = [];
            $bind = [];
            foreach ($parts as $ent => [$tbl, $st, $cr, $nd, $w]) {
                $c = $search[$ent] ?? null;
                if (!$c || ($c['perm'] !== '' && !can($c['perm']))) {
                    continue;
                }
                [$vs, $vb] = $c['visible']($uid);
                $sql[] = "SELECT '$ent' AS entity, t.id AS rid, $st AS status, $cr AS created_at, $nd AS node_id FROM $tbl t WHERE " . ($w ? "$w AND " : '') . $vs;
                $bind = array_merge($bind, $vb);
            }
            if (!$sql) {
                $sql[] = "SELECT 'none' AS entity, 0 AS rid, '' AS status, NULL AS created_at, NULL AS node_id FROM DUAL WHERE 1=0";
            }
            return ['(' . implode(' UNION ALL ', $sql) . ') t LEFT JOIN sys002nodes n ON n.id = t.node_id', $bind];
        },
        'visible' => fn(int $uid) => ['1=1', []],
        'fields' => [
            'entity' => ['rpt.f.entity', 't.entity', 'enum', ['requests', 'instances', 'documents', 'files', 'issued']],
            'status' => ['rpt.f.status', 't.status', 'text'],
            'node' => ['rpt.f.node', 'n.name', 'text'],
            'created_at' => ['rpt.f.created_at', 't.created_at', 'date'],
            'created_ym' => ['rpt.f.created_ym', "DATE_FORMAT(t.created_at, '%Y-%m')", 'text'],
        ],
    ],
];
