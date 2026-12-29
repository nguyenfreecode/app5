<?php
declare(strict_types=1);

namespace App\Modules\Com_search\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Search\Search;

class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const INTS = ['page_size' => [5, 100, 10], 'max_results' => [100, 20000, 2000], 'snippet_len' => [80, 600, 220], 'log_days' => [1, 365, 90]];
    private const BOOLS = ['log_enabled' => 1, 'suggest_enabled' => 1];

    public function indexAction()
    {
        $v = [];
        foreach (self::INTS as $k => $d) {
            $v[$k] = Search::setting($k, (string) $d[2]);
        }
        foreach (self::BOOLS as $k => $d) {
            $v[$k] = Search::setting($k, (string) $d);
        }
        $this->render('com_search/settings/index', ['title' => t('menu.search_settings'), 'v' => $v, 'ints' => self::INTS, 'canEdit' => can('com_search.settings.edit')]);
    }

    public function saveAction()
    {
        Logger::operation('update', 'com_search settings');
        foreach (self::INTS as $k => [$lo, $hi, $d]) {
            Search::saveSetting($k, (string) max($lo, min($hi, (int) $this->request->getPost($k, 'int', $d))));
        }
        foreach (self::BOOLS as $k => $_) {
            Search::saveSetting($k, $this->request->getPost($k) ? '1' : '0');
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_search/settings');
    }
}
