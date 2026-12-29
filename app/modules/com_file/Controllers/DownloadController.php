<?php
declare(strict_types=1);

namespace App\Modules\Com_file\Controllers;

use App\Core\BaseController;
use App\Core\Files;
use App\Core\Repo;

/** Tai xuong / xem tap tin. Chi can dang nhap; quyen quyet dinh boi Files::can (chu so huu, RBAC, chia se, thua huong tu ban ghi cha). */
class DownloadController extends BaseController
{
    protected string $permFunc = '';

    private function file($id, string $need): array
    {
        $f = Repo::find('com_file_files', (int) $id);
        if (!$f || !Files::can($f, $need)) {
            // khong tiet lo tap tin co ton tai hay khong
            http_response_code(404);
            exit('Not found');
        }
        return $f;
    }

    public function getAction($id = null)
    {
        $f = $this->file($id, 'download');
        Files::log((int) $f['id'], 'download');
        Repo::exec('UPDATE com_file_files SET download_count = download_count + 1 WHERE id = ?', [$f['id']]);
        Files::stream($f, false);
    }

    public function viewAction($id = null)
    {
        $f = $this->file($id, 'view');
        Files::log((int) $f['id'], 'view');
        Files::stream($f, true);
    }
}
