<?php
declare(strict_types=1);

namespace App\Modules\Sys_email\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Mail\Mail;

/** Cau hinh chung cua email: duong dan he thong dung trong link, gui tuc thi, tich hop Thong bao. */
class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const CATS = ['business', 'task', 'approval', 'result', 'system'];

    public function indexAction()
    {
        $this->render('sys_email/settings/index', ['title' => t('menu.mail_settings'), 'canEdit' => can('sys_email.settings.edit'), 's' => [
            'app_url' => Mail::setting('app_url', ''), 'send_instant' => Mail::setting('send_instant', '1'), 'notify_enabled' => Mail::setting('notify_enabled', '1'),
            'cats' => array_filter(explode(',', Mail::setting('notify_categories', 'approval,task,result')))], 'cats' => self::CATS, 'auto' => Mail::appUrl()]);
    }

    public function saveAction()
    {
        $url = rtrim(trim((string) $this->request->getPost('app_url', 'string', '')), '/');
        if ($url !== '' && !preg_match('#^https?://[A-Za-z0-9.\-:\[\]]+(/[A-Za-z0-9._~%/\-]*)?$#', $url)) {
            $this->flash('danger', t('msg.invalid_value') . ' (URL)');
            return $this->redirect('sys_email/settings');
        }
        $cats = array_values(array_intersect(self::CATS, (array) $this->request->getPost('cats', null, [])));
        Logger::operation('update', 'sys_email settings');
        Mail::saveSetting('app_url', $url);
        Mail::saveSetting('send_instant', $this->request->getPost('send_instant') ? '1' : '0');
        Mail::saveSetting('notify_enabled', $this->request->getPost('notify_enabled') ? '1' : '0');
        Mail::saveSetting('notify_categories', implode(',', $cats));
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_email/settings');
    }
}
