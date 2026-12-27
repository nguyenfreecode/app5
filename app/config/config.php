<?php
// Cau hinh chung - sua tai day cho phu hop may chu
return [
    'app_name'   => 'App5 ERP',
    'timezone'   => 'Asia/Ho_Chi_Minh',
    'debug'      => true,                 // dat false khi chay that
    'base_uri'   => null,                 // null = tu dong, vd: '/app5/'
    // Dia chi cong khai (scheme://host:port) dung cho link trong email; null = lay theo header Host (khong an toan)
    'app_url'    => 'https://dev.local:1443',
    // So giay HSTS (chi gui qua HTTPS); 0 = tat. Chi bat khi ca host chay HTTPS.
    'hsts'       => 0,
    'per_page'   => 10,                   // so dong mac dinh moi trang
    'trusted_proxies' => [],              // IP reverse proxy duoc tin cay (de doc X-Forwarded-For)
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'username' => 'root',
        'password' => '',
        'dbname'   => 'app5',
        'charset'  => 'utf8mb4',
    ],
    // Gui mail qua SMTP noi bo (LAN). enabled=false: ghi noi dung mail vao storage/logs/mail.log
    'mail' => [
        'enabled'  => false,
        'host'     => '127.0.0.1',
        'port'     => 25,
        'username' => '',
        'password' => '',
        'from'     => 'no-reply@app5.local',
        'from_name'=> 'App5 ERP',
    ],
];
