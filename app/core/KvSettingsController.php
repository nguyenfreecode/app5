<?php
declare(strict_types=1);

namespace App\Core;

/** Trang cau hinh dang khoa-gia tri (bang <module>_settings; module ma so: <module>settings). Controller con khai bao $mod va $defs. */
abstract class KvSettingsController extends BaseController
{
    protected string $permFunc = 'settings';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'edit'];
    protected string $mod = '';
    protected string $titleKey = '';
    /** key => [type bool|int|text|select, min|options, max, default, labelKey(optional)] */
    protected array $defs = [];

    /** Bang cau hinh cua module: sys_<ten> -> sys_<ten>_settings; ma cu (sys_api) -> sys_api_settings. */
    private function table(): string
    {
        return $this->mod . (str_starts_with($this->mod, 'sys_') ? '_settings' : 'settings');
    }

    protected function values(): array
    {
        $db = array_column(Repo::all("SELECT setting_key, setting_value FROM {$this->table()}"), 'setting_value', 'setting_key');
        $v = [];
        foreach ($this->defs as $k => $d) {
            $v[$k] = (string) ($db[$k] ?? $d[3]);
        }
        return $v;
    }

    public function indexAction()
    {
        $this->render('partials/kv_settings', ['title' => t($this->titleKey), 'v' => $this->values(), 'defs' => $this->defs, 'mod' => $this->mod, 'canEdit' => can($this->mod . '.settings.edit')]);
    }

    protected function afterSave(): void
    {
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect($this->mod . '/settings');
        }
        Logger::operation('update', $this->mod . ' settings');
        foreach ($this->defs as $k => $d) {
            $raw = $this->request->getPost($k);
            switch ($d[0]) {
                case 'bool': $val = $raw ? '1' : '0'; break;
                case 'int': $val = (string) max((int) $d[1], min((int) $d[2], $raw === null || $raw === '' ? (int) $d[3] : (int) $raw)); break;
                case 'select': $val = in_array((string) $raw, array_map('strval', array_keys($d[1])), true) ? (string) $raw : (string) $d[3]; break;
                default: $val = mb_substr(trim((string) $raw), 0, 250);
            }
            Repo::exec("INSERT INTO {$this->table()} (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$k, $val]);
        }
        $this->afterSave();
        $this->flash('success', t('msg.saved'));
        return $this->redirect($this->mod . '/settings');
    }
}
