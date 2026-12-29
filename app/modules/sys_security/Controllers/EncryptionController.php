<?php
declare(strict_types=1);

namespace App\Modules\Sys_security\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Security\Sec;

/** Ma hoa va bao ve thong tin nhay cam: kiem ke cac bi mat da ma hoa, xoay khoa ma hoa. */
class EncryptionController extends BaseController
{
    protected string $permFunc = 'encryption';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['rotate' => 'edit'];

    public function indexAction()
    {
        $f = BASE_PATH . '/storage/.appkey';
        $baks = glob($f . '.bak.*') ?: [];
        $this->render('sys_security/encryption/index', ['title' => t('menu.sec_encryption'), 'inv' => Sec::inventory(), 'keyAt' => is_file($f) ? filemtime($f) : null, 'baks' => count($baks), 'canEdit' => can('sys_security.encryption.edit'),
            'https' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
    }

    public function rotateAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('update', 'sys_security rotate encryption key');
            try {
                $n = Sec::rotateKey();
                $this->flash('success', t('sec.rotated', ['n' => $n]));
            } catch (\Throwable $e) {
                $this->flash('danger', t('sec.rotate_fail') . ': ' . mb_substr($e->getMessage(), 0, 150));
            }
        }
        return $this->redirect('sys_security/encryption');
    }
}
