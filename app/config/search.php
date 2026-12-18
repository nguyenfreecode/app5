<?php
/**
 * Nguon tim kiem (sys016). Moi nguon = 1 doi tuong nghiep vu duoc lap chi muc vao sys016index.
 *  label    : khoa dich ten doi tuong        icon : bi-*          perm : quyen xem ('' = chi can dang nhap, quyen xem rieng trong 'visible')
 *  index    : select (id, code, title, body, node_id, upd), from (alias bang chinh la t), where, upd (bieu thuc thoi diem cap nhat)
 *  visible  : fn(int $uid): [sql, bind]  dieu kien SQL tren bang goc (alias t) = chinh quy tac xem cua module do -> ket qua khong bao gio vuot quyen
 *  url      : duong dan mo ban ghi ({id})
 * Module nghiep vu moi: them 1 muc o day roi bam "Lap chi muc" o sys016 > Nguon; khi du lieu doi goi \App\Core\Search\Search::touch('ten', $id).
 */
return [
    'nodes' => [
        'label' => 'srch.ent.nodes', 'icon' => 'bi-building', 'perm' => 'sys002.nodes.view', 'url' => 'sys002/nodes/edit/{id}',
        'index' => ['select' => "t.id, t.code, t.name AS title, CONCAT_WS(' ', t.node_type, t.note) AS body, t.id AS node_id", 'from' => 'sys002nodes t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys002.nodes.view', 't.id'),
    ],
    'users' => [
        'label' => 'srch.ent.users', 'icon' => 'bi-person-badge', 'perm' => 'sys003.users.view', 'url' => 'sys003/users/edit/{id}',
        'index' => ['select' => "t.id, t.username AS code, COALESCE(NULLIF(t.full_name, ''), t.username) AS title, CONCAT_WS(' ', t.employee_code, t.email, t.phone) AS body, NULL AS node_id", 'from' => 'sys003users t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            $s = di('acl')->scope('sys003.users.view');
            if ($s === null) {
                return ['1=1', []];
            }
            [$ph, $b] = \App\Core\Repo::in($s);
            return ["EXISTS (SELECT 1 FROM sys003user_nodes un WHERE un.user_id = t.id AND un.node_id IN ($ph))", $b];
        },
    ],
    'roles' => [
        'label' => 'srch.ent.roles', 'icon' => 'bi-person-lock', 'perm' => 'sys004.roles.view', 'url' => 'sys004/roles/edit/{id}',
        'index' => ['select' => 't.id, t.code, t.name AS title, t.description AS body, NULL AS node_id', 'from' => 'sys004roles t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => ['1=1', []],
    ],
    'documents' => [
        'label' => 'srch.ent.documents', 'icon' => 'bi-journal-text', 'perm' => '', 'url' => 'sys011/documents/view/{id}',
        'index' => ['select' => "t.id, t.doc_no AS code, t.title, CONCAT_WS(' ', t.description, t.tags, (SELECT SUBSTRING(v.body, 1, 15000) FROM sys011versions v WHERE v.id = t.current_version_id)) AS body, t.node_id",
            'from' => 'sys011documents t', 'where' => 't.deleted_at IS NULL', 'upd' => "GREATEST(COALESCE(t.updated_at, t.created_at), COALESCE((SELECT v.created_at FROM sys011versions v WHERE v.id = t.current_version_id), t.created_at))"],
        'visible' => fn(int $uid) => \App\Core\Documents::visibleSql($uid),
    ],
    'files' => [
        'label' => 'srch.ent.files', 'icon' => 'bi-paperclip', 'perm' => '', 'url' => 'sys010/files/view/{id}',
        'index' => ['select' => "t.id, t.ext AS code, COALESCE(NULLIF(t.title, ''), t.original_name) AS title, CONCAT_WS(' ', t.original_name, t.description) AS body, t.node_id", 'from' => 'sys010files t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => \App\Core\Files::visibleSql($uid),
    ],
    'requests' => [
        'label' => 'srch.ent.requests', 'icon' => 'bi-check2-square', 'perm' => '', 'url' => 'sys007/requests/view/{id}',
        'index' => ['select' => 't.id, t.doc_type AS code, t.title, t.note AS body, t.node_id', 'from' => 'sys007requests t', 'where' => '1=1', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            [$sw, $sb] = di('acl')->scopeSql('sys007.requests.view', 't.node_id');
            [$ph, $pb] = \App\Core\Repo::in(array_column(\App\Core\Approval::inbox($uid), 'id'));
            return ["($sw OR t.requester_id = ? OR t.id IN ($ph))", array_merge($sb, [$uid], $pb)];
        },
    ],
    'instances' => [
        'label' => 'srch.ent.instances', 'icon' => 'bi-bezier2', 'perm' => '', 'url' => 'sys006/instances/view/{id}',
        'index' => ['select' => 't.id, t.doc_type AS code, t.title, t.last_error AS body, t.node_id', 'from' => 'sys006instances t', 'where' => '1=1', 'upd' => 't.updated_at'],
        'visible' => function (int $uid) {
            [$sw, $sb] = di('acl')->scopeSql('sys006.instances.view', 't.node_id');
            return ["($sw OR t.created_by = ?)", array_merge($sb, [$uid])];
        },
    ],
    'rules' => [
        'label' => 'srch.ent.rules', 'icon' => 'bi-123', 'perm' => 'sys009.rules.view', 'url' => 'sys009/rules/edit/{id}',
        'index' => ['select' => "t.id, t.code, t.name AS title, CONCAT_WS(' ', t.doc_type, t.prefix, t.description) AS body, t.node_id", 'from' => 'sys009rules t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys009.rules.view', 't.node_id'),
    ],
    'issued' => [
        'label' => 'srch.ent.issued', 'icon' => 'bi-hash', 'perm' => 'sys009.issued.view', 'url' => 'sys009/issued',
        'index' => ['select' => "t.id, t.code, t.code AS title, CONCAT_WS(' ', t.doc_type, t.note) AS body, t.node_id", 'from' => 'sys009issued t', 'where' => '1=1', 'upd' => 't.issued_at'],
        'visible' => fn(int $uid) => di('acl')->scopeSql('sys009.issued.view', 't.node_id'),
    ],
    'notifications' => [
        'label' => 'srch.ent.notifications', 'icon' => 'bi-bell', 'perm' => '', 'url' => 'sys008/inbox/open/{id}',
        'index' => ['select' => 't.id, t.category AS code, t.title, t.body, NULL AS node_id', 'from' => 'sys008notifications t', 'where' => 't.deleted_at IS NULL', 'upd' => 't.updated_at'],
        'visible' => fn(int $uid) => ['EXISTS (SELECT 1 FROM sys008recipients r WHERE r.notification_id = t.id AND r.user_id = ? AND r.hidden_at IS NULL)', [$uid]],
    ],
];
