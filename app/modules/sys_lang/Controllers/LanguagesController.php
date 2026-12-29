<?php
declare(strict_types=1);

namespace App\Modules\Sys_lang\Controllers;

use App\Core\CrudController;
use App\Core\Lang;
use App\Core\Logger;
use App\Core\Repo;

/** Quan ly ngon ngu: them/sua, ngon ngu mac dinh, dinh dang ngay/so/tien te, xuat-nhap tu dien JSON. */
class LanguagesController extends CrudController
{
    protected string $table = 'sys_lang_languages';
    protected string $permFunc = 'languages';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.languages';
    protected array $searchCols = ['t.code', 't.name', 't.native_name'];
    protected string $orderBy = 't.sort_order, t.id';
    protected array $actionPerm = ['import' => 'edit'];
    private ?int $copyFrom = null;

    protected function fields(): array
    {
        $yn = ['active' => t('status.active'), 'inactive' => t('status.inactive')];
        $langs = [];
        foreach (Repo::all('SELECT id, native_name FROM sys_lang_languages WHERE deleted_at IS NULL ORDER BY sort_order, id') as $l) {
            $langs[$l['id']] = $l['native_name'];
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true, 'readonly' => true, 'help' => 'help.lang_code'],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'native_name', 'label' => 'field.native_name', 'required' => true],
            ['name' => 'locale', 'label' => 'field.locale'],
            ['name' => 'date_format', 'label' => 'field.date_format', 'required' => true, 'default' => 'd/m/Y', 'help' => 'help.php_date'],
            ['name' => 'datetime_format', 'label' => 'field.datetime_format', 'required' => true, 'default' => 'd/m/Y H:i'],
            ['name' => 'decimal_sep', 'label' => 'field.decimal_sep', 'required' => true, 'default' => ','],
            ['name' => 'thousand_sep', 'label' => 'field.thousand_sep', 'required' => true, 'default' => '.'],
            ['name' => 'currency_code', 'label' => 'field.currency_code', 'required' => true, 'default' => 'VND'],
            ['name' => 'currency_symbol', 'label' => 'field.currency_symbol', 'required' => true, 'default' => '₫'],
            ['name' => 'currency_position', 'label' => 'field.currency_position', 'type' => 'select', 'required' => true,
                'options' => ['before' => t('field.before'), 'after' => t('field.after')], 'default' => 'after'],
            ['name' => 'currency_decimals', 'label' => 'field.currency_decimals', 'type' => 'number', 'required' => true, 'default' => 0],
            ['name' => 'sort_order', 'label' => 'field.sort_order', 'type' => 'number', 'default' => 0],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'options' => $yn, 'default' => 'active'],
            ['name' => 'is_default', 'label' => 'field.is_default', 'type' => 'checkbox'],
            ['name' => 'copy_from', 'label' => 'field.copy_from', 'type' => 'select', 'options' => $langs, 'readonly' => true, 'help' => 'help.copy_from'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'native_name', 'label' => 'field.native_name'],
            ['type' => 'html', 'label' => 'field.preview', 'fn' => fn(array $r) => e(self::sample($r))],
            ['name' => 'is_default', 'label' => 'field.is_default', 'type' => 'bool'],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    private static function sample(array $l): string
    {
        $n = number_format(1234567.891, (int) $l['currency_decimals'], $l['decimal_sep'], $l['thousand_sep']);
        $money = $l['currency_position'] === 'before' ? $l['currency_symbol'] . $n : $n . ' ' . $l['currency_symbol'];
        return date($l['date_format'], 1798761600) . ' | ' . number_format(1234567.89, 2, $l['decimal_sep'], $l['thousand_sep']) . ' | ' . $money;
    }

    protected function rowActions(array $r): string
    {
        $h = '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_lang/languages/export/' . $r['id'])) . '" title="' . e(t('common.export')) . '"><i class="bi bi-download"></i></a> ';
        if (can('sys_lang.languages.edit')) {
            $h .= '<a class="btn btn-sm btn-outline-secondary" href="' . e(url('sys_lang/languages/import/' . $r['id'])) . '" title="' . e(t('common.import')) . '"><i class="bi bi-upload"></i></a> ';
        }
        return $h;
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $this->copyFrom = !empty($data['copy_from']) ? (int) $data['copy_from'] : null;
        unset($data['copy_from']);
        if (isset($data['code']) && !preg_match('/^[A-Za-z]{2,3}([-_][A-Za-z0-9]{2,8})?$/', $data['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        $isDefault = $data['is_default'] ?? ($old['is_default'] ?? 0);
        $status = $data['status'] ?? ($old['status'] ?? 'active');
        if ($isDefault && $status !== 'active') {
            return t('msg.default_lang_active');
        }
        if ($old && (int) $old['is_default'] && !$isDefault) {
            return t('msg.need_default_lang');
        }
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        if (!empty($data['is_default'])) {
            Repo::exec('UPDATE sys_lang_languages SET is_default = 0 WHERE id <> ? AND is_default = 1', [$id]);
        } elseif (!Repo::val('SELECT COUNT(*) FROM sys_lang_languages WHERE is_default = 1 AND deleted_at IS NULL')) {
            Repo::exec('UPDATE sys_lang_languages SET is_default = 1 WHERE id = ?', [$id]);
        }
        if ($isNew && $this->copyFrom) {
            $rows = Repo::all('SELECT key_id, content FROM sys_lang_translations WHERE language_id = ? AND deleted_at IS NULL', [$this->copyFrom]);
            foreach ($rows as $r) {
                Repo::insert('sys_lang_translations', ['key_id' => $r['key_id'], 'language_id' => $id, 'content' => $r['content']], true, false);
            }
            Logger::operation('create', 'sys_lang_languages#' . $id . ' copy ' . count($rows) . ' translations');
        }
        Lang::flush();
    }

    protected function canDelete(array $row): ?string
    {
        return (int) $row['is_default'] ? t('msg.cannot_delete_default_lang') : null;
    }

    public function deleteAction()
    {
        $r = parent::deleteAction();
        Lang::flush();
        return $r;
    }

    public function restoreAction()
    {
        $r = parent::restoreAction();
        Lang::flush();
        return $r;
    }

    public function exportAction($id = null)
    {
        $lang = Repo::find('sys_lang_languages', (int) $id);
        if (!$lang) {
            return $this->notFound();
        }
        $rows = Repo::all(
            'SELECT k.key_code, t.content FROM sys_lang_translations t JOIN sys_lang_keys k ON k.id = t.key_id AND k.deleted_at IS NULL
              WHERE t.language_id = ? AND t.deleted_at IS NULL ORDER BY k.key_code', [$lang['id']]);
        $map = [];
        foreach ($rows as $r) {
            $map[$r['key_code']] = $r['content'];
        }
        Logger::operation('view', 'export language ' . $lang['code']);
        return $this->download('lang_' . $lang['code'] . '.json',
            json_encode(['language' => $lang['code'], 'translations' => $map], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'application/json');
    }

    public function importAction($id = null)
    {
        $lang = Repo::find('sys_lang_languages', (int) $id);
        if (!$lang) {
            return $this->notFound();
        }
        if ($this->request->isPost()) {
            $file = $this->request->hasFiles() ? $this->request->getUploadedFiles()[0] : null;
            $json = $file && $file->getError() === 0 && $file->getSize() < 5 * 1024 * 1024 ? json_decode((string) file_get_contents($file->getTempName()), true) : null;
            if (!is_array($json) || !isset($json['translations']) || !is_array($json['translations'])) {
                $this->flash('danger', t('msg.invalid_file'));
                return $this->redirect('sys_lang/languages/import/' . $lang['id']);
            }
            $n = 0;
            foreach ($json['translations'] as $key => $text) {
                if (!is_string($key) || !is_string($text) || !preg_match('/^[A-Za-z0-9_.\-]{1,150}$/', $key)) {
                    continue;
                }
                $kid = Repo::val('SELECT id FROM sys_lang_keys WHERE key_code = ?', [$key]);
                if (!$kid) {
                    $kid = Repo::insert('sys_lang_keys', ['key_code' => $key, 'module' => explode('.', $key)[0]], true, false);
                }
                $tid = Repo::val('SELECT id FROM sys_lang_translations WHERE key_id = ? AND language_id = ?', [$kid, $lang['id']]);
                if ($tid) {
                    Repo::update('sys_lang_translations', $tid, ['content' => $text, 'deleted_at' => null, 'deleted_by' => null], true, false);
                } else {
                    Repo::insert('sys_lang_translations', ['key_id' => $kid, 'language_id' => $lang['id'], 'content' => $text], true, false);
                }
                $n++;
            }
            Lang::flush();
            Logger::operation('update', 'import language ' . $lang['code'] . ': ' . $n . ' keys');
            $this->flash('success', t('msg.imported', ['n' => $n]));
            return $this->redirect('sys_lang/languages');
        }
        $this->render('sys_lang/languages/import', ['title' => t('common.import') . ': ' . $lang['native_name'], 'lang' => $lang]);
    }
}
