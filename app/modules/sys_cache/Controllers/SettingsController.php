<?php
declare(strict_types=1);

namespace App\Modules\Sys_cache\Controllers;

use App\Core\BaseController;
use App\Core\Cache\Cache;
use App\Core\Logger;

class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const INTS = ['default_ttl' => [0, 31536000, 300], 'max_mb' => [0, 102400, 200], 'stats_days' => [1, 365, 30], 'log_days' => [1, 365, 90]];
    private const BOOLS = ['enabled' => 1, 'stats_enabled' => 1];

    public function indexAction()
    {
        $v = [];
        foreach (self::INTS as $k => $d) {
            $v[$k] = Cache::setting($k, (string) $d[2]);
        }
        foreach (self::BOOLS as $k => $d) {
            $v[$k] = Cache::setting($k, (string) $d);
        }
        $this->render('sys_cache/settings/index', ['title' => t('menu.cache_settings'), 'v' => $v, 'ints' => self::INTS, 'canEdit' => can('sys_cache.settings.edit')]);
    }

    public function saveAction()
    {
        Logger::operation('update', 'sys_cache settings');
        foreach (self::INTS as $k => [$lo, $hi, $d]) {
            Cache::saveSetting($k, (string) max($lo, min($hi, (int) $this->request->getPost($k, 'int', $d))));
        }
        foreach (self::BOOLS as $k => $_) {
            Cache::saveSetting($k, $this->request->getPost($k) ? '1' : '0');
        }
        Cache::rebuildPolicy();
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_cache/settings');
    }
}
