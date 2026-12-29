<?php
declare(strict_types=1);

namespace App\Modules\Com_file\Controllers;

use App\Core\BaseController;
use App\Core\Files;
use App\Core\Logger;
use App\Core\Repo;

/** Tap tin dinh kem cua ban ghi nghiep vu (khai bao trong app/config/attachables.php). Quyen = quyen tren ban ghi cha. */
class AttachmentsController extends BaseController
{
    protected string $permFunc = '';

    public function uploadAction()
    {
        $type = (string) $this->post('ref_type');
        $id = (int) $this->request->getPost('ref_id', 'int', 0);
        $back = $this->backUrl();
        if (!$this->request->isPost() || !Files::refAllowed($type, $id, 'edit')) {
            $this->flash('danger', t('msg.forbidden'));
            return $this->redirect($back);
        }
        $uploads = FilesController::incoming('attachments');
        if (!$uploads) {
            $this->flash('danger', t('fl.err.no_file'));
            return $this->redirect($back);
        }
        $node = (int) ((require APP_PATH . '/config/attachables.php')[$type]['node'] ?? static fn() => 0)($id);
        Logger::operation('create', "attach to $type#$id");
        $ok = 0;
        foreach ($uploads as $u) {
            try {
                Files::store($u, ['ref_type' => $type, 'ref_id' => $id, 'node_id' => $node ?: null, 'visibility' => 'private']);
                $ok++;
            } catch (\RuntimeException $e) {
                $this->flash('danger', Files::cleanName((string) $u['name']) . ': ' . $e->getMessage());
            }
        }
        $ok && $this->flash('success', t('fl.uploaded', ['n' => (string) $ok]));
        return $this->redirect($back);
    }

    public function deleteAction()
    {
        $f = $this->request->isPost() ? Repo::find('com_file_files', (int) $this->request->getPost('id', 'int', 0)) : null;
        $back = $this->backUrl();
        // chi tep dinh kem; nguoi tai len hoac nguoi co quyen sua ban ghi cha moi duoc go
        if ($f && $f['ref_type'] && Files::refAllowed($f['ref_type'], (int) $f['ref_id'], 'edit') && ((int) $f['owner_id'] === (int) di('auth')->id() || Files::can($f, 'manage'))) {
            Logger::operation('delete', 'detach file#' . $f['id']);
            Repo::softDelete('com_file_files', $f['id']);
            Files::log((int) $f['id'], 'delete');
            $this->flash('success', t('msg.deleted'));
        } else {
            $this->flash('danger', t('msg.forbidden'));
        }
        return $this->redirect($back);
    }

    /** Chi quay lai duong dan noi bo. */
    private function backUrl(): string
    {
        $b = ltrim((string) $this->post('back'), '/');
        return preg_match('#^[a-z0-9_\-/]{1,120}$#i', $b) ? $b : '';
    }
}
