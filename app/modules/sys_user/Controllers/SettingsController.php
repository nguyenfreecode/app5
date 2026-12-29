<?php
declare(strict_types=1);

namespace App\Modules\Sys_user\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Cau hinh bao mat dang nhap / phien lam viec (sys_user_settings). */
class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];

    private const DEF = [
        'session_lifetime_minutes' => ['int', 5, 1440],
        'captcha_enabled'          => ['bool'],
        'max_failed_attempts'      => ['int', 1, 20],
        'lock_minutes'             => ['int', 1, 1440],
        'reset_token_minutes'      => ['int', 5, 1440],
        'password_min_length'      => ['int', 6, 64],
    ];

    public function indexAction()
    {
        $rows = Repo::all('SELECT * FROM sys_user_settings ORDER BY setting_key');
        $this->render('sys_user/settings/index', ['title' => t('menu.settings'), 'rows' => $rows, 'def' => self::DEF, 'canEdit' => can('sys_user.settings.edit')]);
    }

    public function saveAction()
    {
        $errors = [];
        $changes = 0;
        Logger::operation('update', 'update system settings');
        foreach (self::DEF as $key => $def) {
            $old = Repo::one('SELECT * FROM sys_user_settings WHERE setting_key = ?', [$key]);
            if ($def[0] === 'bool') {
                $val = $this->request->getPost($key) ? '1' : '0';
            } else {
                $val = trim((string) $this->request->getPost($key));
                if (!ctype_digit($val) || (int) $val < $def[1] || (int) $val > $def[2]) {
                    $errors[] = $key . ' (' . $def[1] . '–' . $def[2] . ')';
                    continue;
                }
            }
            if ($old && $old['setting_value'] !== $val) {
                Repo::exec('UPDATE sys_user_settings SET setting_value = ? WHERE setting_key = ?', [$val, $key]);
                Logger::data('sys_user_settings', $key, 'update', $old, ['setting_key' => $key, 'setting_value' => $val] + $old);
                $changes++;
            }
        }
        if ($errors) {
            $this->flash('danger', t('msg.invalid_value') . ': ' . implode(', ', $errors));
        } else {
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('sys_user/settings');
    }
}
