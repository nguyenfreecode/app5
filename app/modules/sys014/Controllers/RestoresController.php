<?php
declare(strict_types=1);

namespace App\Modules\Sys014\Controllers;

use App\Core\Backup\Backup;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Lich su phuc hoi + thuc hien phuc hoi (yeu cau go chu RESTORE). */
class RestoresController extends BaseController
{
    use SuperOnly;

    protected string $permFunc = 'restores';
    protected array $actionPerm = ['run' => 'add'];

    public function indexAction()
    {
        $pg = Repo::page('r.*, b.file_name, b.backup_type, u.username', 'sys014restores r LEFT JOIN sys014backups b ON b.id = r.backup_id LEFT JOIN sys003users u ON u.id = r.created_by', ['1=1'], [], 'r.id DESC', $this->page());
        $this->render('sys014/restores/index', ['title' => t('menu.restores'), 'pg' => $pg]);
    }

    public function runAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys014/restores');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $scope = (string) $this->post('scope', 'both');
        if ($this->post('confirm') !== 'RESTORE') {
            $this->flash('danger', t('bk.err.confirm'));
            return $this->redirect('sys014/backups/confirm/' . $id);
        }
        Logger::operation('other', "sys014 restore backup#$id scope=$scope");
        [$ok, $msg] = Backup::restore($id, $scope);
        if ($ok) {
            // du lieu nguoi dung/phien da thay doi: dang xuat de dang nhap lai
            di('session')->destroy();
            di('session')->start();
            di('session')->set('flash', [['type' => 'success', 'msg' => t('bk.restored_relogin')]]);
            return $this->redirect('sys003/auth/login');
        }
        $this->flash('danger', t('bk.restore_fail') . ': ' . $msg);
        return $this->redirect('sys014/restores');
    }
}
