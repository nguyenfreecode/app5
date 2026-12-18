<?php
declare(strict_types=1);

/**
 * Doi tuong co the nhap/xuat hang loat (sys012). Khoa => lop con cua App\Core\Io\IoEntity.
 * Module nghiep vu them 1 dong o day (lop dat o dau cung duoc, miem la autoload duoc), vd:
 *   'bsn001.products' => \App\Modules\Bsn001\Io\ProductsEntity::class,
 */
return [
    'sys002.nodes' => \App\Core\Io\NodesEntity::class,
    'sys003.users' => \App\Core\Io\UsersEntity::class,
    'sys009.rules' => \App\Core\Io\RulesEntity::class,
];
