<?php
/**
 * Nguon tim kiem (com_search). Moi nguon = 1 doi tuong nghiep vu duoc lap chi muc vao com_search_index.
 *  label    : khoa dich ten doi tuong        icon : bi-*          perm : quyen xem ('' = chi can dang nhap, quyen xem rieng trong 'visible')
 *  index    : select (id, code, title, body, node_id, upd), from (alias bang chinh la t), where, upd (bieu thuc thoi diem cap nhat)
 *  visible  : fn(int $uid): [sql, bind]  dieu kien SQL tren bang goc (alias t) = chinh quy tac xem cua module do -> ket qua khong bao gio vuot quyen
 *  url      : duong dan mo ban ghi ({id})
 * Module nghiep vu moi: them 1 muc o day roi bam "Lap chi muc" o com_search > Nguon; khi du lieu doi goi \App\Core\Search\Search::touch('ten', $id).
 */
return [
    'nodes' => [
        'label' => 'srch.ent.nodes', 'icon' => 'bi-building', 'perm' => 'sys_org.nodes.view', 'url' => 'sys_org/nodes/edit/{id}',
        'index' => ['select' => "t.id, t.code, t.name AS title, CONCAT_WS(' ', t.node_type, t.note) AS body, t.id AS node_id", 'from' => 'sys_org_nodes t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys_org.nodes.view', 't.id'),
    ],
    'users' => [
        'label' => 'srch.ent.users', 'icon' => 'bi-person-badge', 'perm' => 'sys_user.users.view', 'url' => 'sys_user/users/edit/{id}',
        'index' => ['select' => "t.id, t.username AS code, COALESCE(NULLIF(t.full_name, ''), t.username) AS title, CONCAT_WS(' ', t.employee_code, t.email, t.phone) AS body, NULL AS node_id", 'from' => 'sys_user_users t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            $s = di('acl')->scope('sys_user.users.view');
            if ($s === null) {
                return ['1=1', []];
            }
            [$ph, $b] = \App\Core\Repo::in($s);
            return ["EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = t.id AND un.node_id IN ($ph))", $b];
        },
    ],
    'roles' => [
        'label' => 'srch.ent.roles', 'icon' => 'bi-person-lock', 'perm' => 'sys_acl.roles.view', 'url' => 'sys_acl/roles/edit/{id}',
        'index' => ['select' => 't.id, t.code, t.name AS title, t.description AS body, NULL AS node_id', 'from' => 'sys_acl_roles t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => ['1=1', []],
    ],
    'documents' => [
        'label' => 'srch.ent.documents', 'icon' => 'bi-journal-text', 'perm' => '', 'url' => 'com_document/documents/view/{id}',
        'index' => ['select' => "t.id, t.doc_no AS code, t.title, CONCAT_WS(' ', t.description, t.tags, (SELECT SUBSTRING(v.body, 1, 15000) FROM com_document_versions v WHERE v.id = t.current_version_id)) AS body, t.node_id",
            'from' => 'com_document_documents t', 'where' => 't.deleted_at IS NULL', 'upd' => "GREATEST(COALESCE(t.updated_at, t.created_at), COALESCE((SELECT v.created_at FROM com_document_versions v WHERE v.id = t.current_version_id), t.created_at))"],
        'visible' => fn(int $uid) => \App\Core\Documents::visibleSql($uid),
    ],
    'files' => [
        'label' => 'srch.ent.files', 'icon' => 'bi-paperclip', 'perm' => '', 'url' => 'com_file/files/view/{id}',
        'index' => ['select' => "t.id, t.ext AS code, COALESCE(NULLIF(t.title, ''), t.original_name) AS title, CONCAT_WS(' ', t.original_name, t.description) AS body, t.node_id", 'from' => 'com_file_files t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => \App\Core\Files::visibleSql($uid),
    ],
    'requests' => [
        'label' => 'srch.ent.requests', 'icon' => 'bi-check2-square', 'perm' => '', 'url' => 'sys_approval/requests/view/{id}',
        'index' => ['select' => 't.id, t.doc_type AS code, t.title, t.note AS body, t.node_id', 'from' => 'sys_approval_requests t', 'where' => '1=1', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            [$sw, $sb] = di('acl')->scopeSql('sys_approval.requests.view', 't.node_id');
            [$ph, $pb] = \App\Core\Repo::in(array_column(\App\Core\Approval::inbox($uid), 'id'));
            return ["($sw OR t.requester_id = ? OR t.id IN ($ph))", array_merge($sb, [$uid], $pb)];
        },
    ],
    'instances' => [
        'label' => 'srch.ent.instances', 'icon' => 'bi-bezier2', 'perm' => '', 'url' => 'sys_workflow/instances/view/{id}',
        'index' => ['select' => 't.id, t.doc_type AS code, t.title, t.last_error AS body, t.node_id', 'from' => 'sys_workflow_instances t', 'where' => '1=1', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            [$sw, $sb] = di('acl')->scopeSql('sys_workflow.instances.view', 't.node_id');
            return ["($sw OR t.created_by = ?)", array_merge($sb, [$uid])];
        },
    ],
    'rules' => [
        'label' => 'srch.ent.rules', 'icon' => 'bi-123', 'perm' => 'sys_sequence.rules.view', 'url' => 'sys_sequence/rules/edit/{id}',
        'index' => ['select' => "t.id, t.code, t.name AS title, CONCAT_WS(' ', t.doc_type, t.prefix, t.description) AS body, t.node_id", 'from' => 'sys_sequence_rules t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys_sequence.rules.view', 't.node_id'),
    ],
    'issued' => [
        'label' => 'srch.ent.issued', 'icon' => 'bi-hash', 'perm' => 'sys_sequence.issued.view', 'url' => 'sys_sequence/issued',
        'index' => ['select' => "t.id, t.code, t.code AS title, CONCAT_WS(' ', t.doc_type, t.note) AS body, t.node_id", 'from' => 'sys_sequence_issued t', 'where' => '1=1', 'upd' => 't.issued_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys_sequence.issued.view', 't.node_id'),
    ],
    'notifications' => [
        'label' => 'srch.ent.notifications', 'icon' => 'bi-bell', 'perm' => '', 'url' => 'com_notification/inbox/open/{id}',
        'index' => ['select' => 't.id, t.category AS code, t.title, t.body, NULL AS node_id', 'from' => 'com_notification_notifications t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => ['EXISTS (SELECT 1 FROM com_notification_recipients r WHERE r.notification_id = t.id AND r.user_id = ? AND r.hidden_at IS NULL)', [$uid]],
    ],
];
