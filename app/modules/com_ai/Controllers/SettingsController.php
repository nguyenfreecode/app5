<?php
declare(strict_types=1);

namespace App\Modules\Com_ai\Controllers;

use App\Core\Ai\Ai;
use App\Core\BaseController;
use App\Core\Logger;

class SettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    private const INTS = ['context_rows' => [1, 20, 6], 'context_chars' => [1000, 30000, 6000], 'doc_chars' => [1000, 60000, 8000], 'history_days' => [1, 3650, 365]];
    private const BOOLS = ['enabled' => 1, 'mask_pii' => 1, 'store_content' => 0, 'ssl_verify' => 1];

    public function indexAction()
    {
        $v = [];
        foreach (self::INTS as $k => $d) {
            $v[$k] = Ai::setting($k, (string) $d[2]);
        }
        foreach (self::BOOLS as $k => $d) {
            $v[$k] = Ai::setting($k, (string) $d);
        }
        $v['currency'] = Ai::setting('currency', 'USD');
        $this->render('com_ai/settings/index', ['title' => t('menu.ai_settings'), 'v' => $v, 'ints' => self::INTS, 'bools' => array_keys(self::BOOLS), 'canEdit' => can('com_ai.settings.edit')]);
    }

    public function saveAction()
    {
        Logger::operation('update', 'com_ai settings');
        foreach (self::INTS as $k => [$lo, $hi, $d]) {
            Ai::saveSetting($k, (string) max($lo, min($hi, (int) $this->request->getPost($k, 'int', $d))));
        }
        foreach (self::BOOLS as $k => $_) {
            Ai::saveSetting($k, $this->request->getPost($k) ? '1' : '0');
        }
        Ai::saveSetting('currency', mb_substr(preg_replace('/[^A-Za-z$€₫¥£ ]/u', '', (string) $this->request->getPost('currency', null, 'USD')), 0, 5) ?: 'USD');
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_ai/settings');
    }
}
