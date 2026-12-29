<?php
// Doi tuong du lieu co the bo sung truong tuy chinh (com_customfield): ma => [bang, nhan dich, quyen xem/sua gia tri]
return [
    'users'     => ['sys_user_users', 'cf.e.users', 'sys_user.users.edit'],
    'nodes'     => ['sys_org_nodes', 'cf.e.nodes', 'sys_org.nodes.edit'],
    'documents' => ['com_document_documents', 'cf.e.documents', 'com_document.documents.edit'],
    'requests'  => ['sys_approval_requests', 'cf.e.requests', 'sys_approval.requests.edit'],
    'categories' => ['com_document_categories', 'cf.e.categories', 'com_document.categories.edit'],
];
