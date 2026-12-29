<?php
declare(strict_types=1);

namespace App\Modules\Sys_lang\Controllers;

use App\Core\CrudController;
use App\Core\Lang;
use App\Core\Repo;

/** Quan ly tu khoa (sys_lang_keys) va noi dung dich theo tung ngon ngu (sys_lang_translations). */
class TranslationsController extends CrudController
{
    protected string $table = 'sys_lang_keys';
    protected string $permFunc = 'translations';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.translations';
    protected array $searchCols = ['t.key_code', 't.description', '(SELECT GROUP_CONCAT(tt.content SEPARATOR " ") FROM sys_lang_translations tt WHERE tt.key_id = t.id AND tt.deleted_at IS NULL)'];
    protected string $orderBy = 't.key_code';
    private array $trCache = [];

    private function langs(): array
    {
        return array_values(di('lang')->languages());
    }

    /** @return array<int,string> language_id => content */
    private function trFor(int $keyId): array
    {
        if (!isset($this->trCache[$keyId])) {
            $m = [];
            foreach (Repo::all('SELECT language_id, content FROM sys_lang_translations WHERE key_id = ? AND deleted_at IS NULL', [$keyId]) as $r) {
                $m[(int) $r['language_id']] = $r['content'];
            }
            $this->trCache[$keyId] = $m;
        }
        return $this->trCache[$keyId];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'key_code', 'label' => 'field.key_code', 'required' => true, 'unique' => true, 'readonly' => true, 'help' => 'help.key_code'],
            ['name' => 'module', 'label' => 'field.module', 'required' => true, 'default' => 'common'],
            ['name' => 'description', 'label' => 'field.description', 'nullable' => true],
        ];
    }

    protected function columns(): array
    {
        $cols = [
            ['name' => 'key_code', 'label' => 'field.key_code'],
            ['name' => 'module', 'label' => 'field.module'],
        ];
        foreach ($this->langs() as $l) {
            $lid = (int) $l['id'];
            $cols[] = ['type' => 'html', 'label' => $l['native_name'], 'fn' => function (array $r) use ($lid): string {
                $v = $this->trFor((int) $r['id'])[$lid] ?? null;
                return $v === null || $v === '' ? '<span class="badge text-bg-warning">—</span>' : e(mb_strimwidth($v, 0, 60, '…'));
            }];
        }
        return $cols;
    }

    protected function filtersHtml(): string
    {
        $mods = Repo::all('SELECT DISTINCT module FROM sys_lang_keys WHERE deleted_at IS NULL ORDER BY module');
        $cur = (string) $this->request->getQuery('module', 'string', '');
        $h = '<div class="col-auto"><select name="module" class="form-select form-select-sm"><option value="">' . e(t('field.module')) . '</option>';
        foreach ($mods as $m) {
            $h .= '<option value="' . e($m['module']) . '"' . ($cur === $m['module'] ? ' selected' : '') . '>' . e($m['module']) . '</option>';
        }
        $h .= '</select></div><div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="missing" value="1" id="missing"'
            . ($this->request->getQuery('missing') ? ' checked' : '') . '><label class="form-check-label" for="missing">' . e(t('common.missing_only')) . '</label></div></div>';
        return $h;
    }

    protected function extraFilters(array &$where, array &$bind): void
    {
        if ($m = (string) $this->request->getQuery('module', 'string', '')) {
            $where[] = 't.module = ?';
            $bind[] = $m;
        }
        if ($this->request->getQuery('missing')) {
            $where[] = "(SELECT COUNT(*) FROM sys_lang_translations tt WHERE tt.key_id = t.id AND tt.deleted_at IS NULL AND tt.content <> '')
                        < (SELECT COUNT(*) FROM sys_lang_languages WHERE deleted_at IS NULL AND status = 'active')";
        }
    }

    protected function formVars(?array $row): array
    {
        if ($this->request->isPost() && is_array($_POST['tr'] ?? null)) {
            $existing = array_map('strval', $_POST['tr']);
        } else {
            $existing = $row ? $this->trFor((int) $row['id']) : [];
        }
        $h = '<hr><h6>' . e(t('menu.translations')) . '</h6>';
        foreach ($this->langs() as $l) {
            $lid = (int) $l['id'];
            $h .= '<div class="mb-3 row"><label class="col-sm-3 col-form-label">' . e($l['native_name']) . ' <small class="text-muted">(' . e($l['code']) . ')</small></label>'
                . '<div class="col-sm-9"><textarea class="form-control" name="tr[' . $lid . ']" rows="2">' . e($existing[$lid] ?? '') . '</textarea></div></div>';
        }
        return ['extraFormHtml' => $h];
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        $tr = $this->request->getPost('tr');
        if (is_array($tr)) {
            foreach ($this->langs() as $l) {
                $lid = (int) $l['id'];
                $text = trim((string) ($tr[$lid] ?? ''));
                $tid = Repo::val('SELECT id FROM sys_lang_translations WHERE key_id = ? AND language_id = ?', [$id, $lid]);
                if ($text === '') {
                    if ($tid) {
                        Repo::softDelete('sys_lang_translations', $tid);
                    }
                } elseif ($tid) {
                    Repo::update('sys_lang_translations', $tid, ['content' => $text, 'deleted_at' => null, 'deleted_by' => null]);
                } else {
                    Repo::insert('sys_lang_translations', ['key_id' => $id, 'language_id' => $lid, 'content' => $text]);
                }
            }
        }
        Lang::flush();
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (isset($data['key_code']) && !preg_match('/^[A-Za-z0-9_.\-]{1,150}$/', $data['key_code'])) {
            return t('msg.invalid_value') . ' (key)';
        }
        return null;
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
}
