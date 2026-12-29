<?php
declare(strict_types=1);

namespace App\Modules\Sys_security\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Security\Sec;

/** Chinh sach mat khau, khoa tai khoan, phien dang nhap va phat hien bat thuong. Cac khoa san co cua sys_user duoc cap nhat tai day. */
class PolicyController extends BaseController
{
    protected string $permFunc = 'policy';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    /** [nguon, khoa] => [loai, min, max, mac dinh] ; nguon: 3 = sys_user_settings (dung chung voi cac module cu), 4 = sys_security_settings */
    private const DEFS = [
        'Password' => [
            ['3', 'password_min_length', 'int', 6, 64, 8], ['4', 'pw_upper', 'bool'], ['4', 'pw_lower', 'bool'], ['4', 'pw_symbol', 'bool'],
            ['4', 'pw_expire_days', 'int', 0, 3650, 0], ['4', 'pw_history', 'int', 0, 24, 0],
        ],
        'Session' => [
            ['3', 'session_lifetime_minutes', 'int', 5, 1440, 120], ['4', 'max_sessions', 'int', 0, 20, 0],
            ['3', 'max_failed_attempts', 'int', 1, 20, 5], ['3', 'lock_minutes', 'int', 1, 1440, 15],
        ],
        'Detect' => [
            ['4', 'fail_burst', 'int', 2, 100, 5], ['4', 'fail_window', 'int', 1, 1440, 10], ['4', 'mass_delete', 'int', 0, 10000, 20],
            ['4', 'new_ip_alert', 'bool'], ['4', 'offhours_alert', 'bool'], ['4', 'offhours_start', 'int', 0, 23, 22], ['4', 'offhours_end', 'int', 0, 23, 5],
            ['4', 'alert_notify', 'bool'], ['4', 'event_days', 'int', 1, 3650, 180],
        ],
    ];

    private function cur(string $src, string $k, $def): string
    {
        if ($src === '3') {
            return Auth::setting($k, (string) $def);
        }
        return Sec::setting($k);
    }

    public function indexAction()
    {
        $v = [];
        foreach (self::DEFS as $grp => $list) {
            foreach ($list as $d) {
                $v[$d[1]] = $this->cur($d[0], $d[1], $d[5] ?? 0);
            }
        }
        $this->render('sys_security/policy/index', ['title' => t('menu.sec_policy'), 'defs' => self::DEFS, 'v' => $v, 'canEdit' => can('sys_security.policy.edit')]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_security/policy');
        }
        Logger::operation('update', 'sys_security policy');
        foreach (self::DEFS as $list) {
            foreach ($list as $d) {
                [$src, $k, $type] = $d;
                $raw = $this->request->getPost($k);
                $val = $type === 'bool' ? ($raw ? '1' : '0') : (string) max((int) $d[3], min((int) $d[4], $raw === null || $raw === '' ? (int) $d[5] : (int) $raw));
                $tbl = $src === '3' ? 'sys_user_settings' : 'sys_security_settings';
                Repo::exec("INSERT INTO $tbl (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$k, $val]);
            }
        }
        \App\Core\Cache\Cache::flush('settings');
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_security/policy');
    }
}
