<?php
declare(strict_types=1);

namespace App\Modules\Sys_backup\Controllers;

use Phalcon\Mvc\Dispatcher;

/** Ban sao luu chua du lieu cua moi cong ty: ngoai quyen chuc nang, chi quan tri he thong (toan quyen) moi duoc dung. */
trait SuperOnly
{
    public function beforeExecuteRoute(Dispatcher $d)
    {
        $ok = parent::beforeExecuteRoute($d);
        if ($ok !== false && $d->getActionName() !== 'forbidden' && !di('acl')->isSuper()) {
            $d->forward(['action' => 'forbidden']);
            return false;
        }
        return $ok;
    }
}
