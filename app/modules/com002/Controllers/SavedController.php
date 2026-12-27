<?php
declare(strict_types=1);

namespace App\Modules\Com002\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Tim kiem da luu cua chinh nguoi dung (moi nguoi chi thay/xoa cua minh). */
class SavedController extends BaseController
{
    protected string $permFunc = 'saved';
    protected array $actionPerm = ['save' => 'add'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $pg = Repo::page('s.*', 'com002saved s', ['s.user_id = ?', $trash ? 's.deleted_at IS NOT NULL' : 's.deleted_at IS NULL'], [(int) di('auth')->id()], 's.name', $this->page());
        $this->render('com002/saved/index', ['title' => t('menu.search_saved'), 'pg' => $pg, 'trash' => $trash, 'canDel' => can('com002.saved.delete')]);
    }

    public function saveAction()
    {
        $qs = (string) $this->request->getPost('qs', null, '');
        parse_str($qs, $arr);
        unset($arr['page']);
        $name = trim((string) $this->post('name', ''));
        if ($name === '' || !isset($arr['q']) && empty($arr['e'])) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect('com002/search?' . $qs);
        }
        $clean = http_build_query($arr);
        Logger::operation('create', 'com002saved (new)');
        Repo::insert('com002saved', ['user_id' => (int) di('auth')->id(), 'name' => mb_substr($name, 0, 150), 'query_string' => mb_substr($clean, 0, 990)]);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com002/search?' . $clean);
    }

    private function mine(): ?array
    {
        $s = $this->request->isPost() ? Repo::find('com002saved', (int) $this->request->getPost('id', 'int', 0), true) : null;
        return $s && (int) $s['user_id'] === (int) di('auth')->id() ? $s : null;
    }

    public function deleteAction()
    {
        if (($s = $this->mine()) && $s['deleted_at'] === null) {
            Logger::operation('delete', 'com002saved#' . $s['id']);
            Repo::softDelete('com002saved', (int) $s['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('com002/saved');
    }

    public function restoreAction()
    {
        if (($s = $this->mine()) && $s['deleted_at'] !== null) {
            Logger::operation('restore', 'com002saved#' . $s['id']);
            Repo::restore('com002saved', (int) $s['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com002/saved?trash=1');
    }
}
