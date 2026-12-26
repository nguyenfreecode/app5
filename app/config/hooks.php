<?php
// Hook khi mot yeu cau phe duyet ket thuc: 'loai_chung_tu' => 'Lop::phuongThucTinh'
// Ham nhan (array $request, string $result) voi $result = approved | rejected | revision | cancelled.
// Vi du: 'bsn001.products' => 'App\\Modules\\Bsn001\\Hooks::onApproval',
return [
    'bsn001.products' => 'App\\Modules\\Bsn001\\Svc::onApproval',
    'wf:bsn001.products' => 'App\\Modules\\Bsn001\\Svc::onWorkflow',
];
