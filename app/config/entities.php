<?php
declare(strict_types=1);

/**
 * Doi tuong co the nhap/xuat hang loat (com_importexport). Khoa => lop con cua App\Core\Io\IoEntity.
 * Module nghiep vu them 1 dong o day (lop dat o dau cung duoc, miem la autoload duoc), vd:
 *   'bsn001.products' => \App\Modules\Bsn001\Io\ProductsEntity::class,
 */
return [
    'sys_org.nodes' => \App\Core\Io\NodesEntity::class,
    'sys_user.users' => \App\Core\Io\UsersEntity::class,
    'sys_sequence.rules' => \App\Core\Io\RulesEntity::class,
    'sys_masterdata.items' => \App\Core\Io\CatalogItemsEntity::class,
];
