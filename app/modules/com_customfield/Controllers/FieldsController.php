<?php
declare(strict_types=1);

namespace App\Modules\Com_customfield\Controllers;

use App\Core\CrudController;
use App\Core\CustomFields\CustomFields;
use App\Core\Repo;

/** Dinh nghia truong tuy chinh theo module/doi tuong du lieu. */
class FieldsController extends CrudController
{
    protected string $table = 'com_customfield_fields';
    protected string $permFunc = 'fields';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.cf_fields';
    protected array $searchCols = ['t.code', 't.label', 't.entity'];
    protected string $orderBy = 't.entity, t.sort_order, t.id';

    protected function fields(): array
    {
        $ents = [];
        foreach (CustomFields::entities() as $k => $e) {
            $ents[$k] = t($e[1]);
        }
        $types = [];
        foreach (CustomFields::TYPES as $x) {
            $types[$x] = t('cf.t.' . $x);
        }
        return [
            ['name' => 'entity', 'label' => 'cf.entity', 'type' => 'select', 'required' => true, 'options' => $ents, 'readonly' => true],
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'readonly' => true, 'help' => 'cf.code_hint'],
            ['name' => 'label', 'label' => 'cf.label', 'required' => true],
            ['name' => 'field_type', 'label' => 'cf.type', 'type' => 'select', 'required' => true, 'default' => 'text', 'options' => $types],
            ['name' => 'is_required', 'label' => 'cf.required', 'type' => 'checkbox'],
            ['name' => 'default_value', 'label' => 'cf.default', 'nullable' => true],
            ['name' => 'options', 'label' => 'cf.options', 'type' => 'textarea', 'nullable' => true, 'help' => 'cf.options_hint'],
            ['name' => 'show_if', 'label' => 'cf.show_if', 'nullable' => true, 'help' => 'cf.show_if_hint'],
            ['name' => 'help_text', 'label' => 'cf.help', 'nullable' => true],
            ['name' => 'sort_order', 'label' => 'cf.sort', 'type' => 'number', 'default' => 0],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'checkbox'],
        ];
    }

    protected function showForm(?array $row, array $values, array $errors = []): void
    {
        if (!$row) {
            $values += ['enabled' => 1];
        }
        parent::showForm($row, $values, $errors);
    }

    protected function columns(): array
    {
        return [
            ['type' => 'html', 'label' => 'cf.entity', 'fn' => fn(array $r) => e(t((CustomFields::entities()[$r['entity']][1] ?? 'cf.e.' . $r['entity'])))],
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'label', 'label' => 'cf.label'],
            ['type' => 'html', 'label' => 'cf.type', 'fn' => fn(array $r) => e(t('cf.t.' . $r['field_type']))],
            ['name' => 'is_required', 'label' => 'cf.required', 'type' => 'bool'],
            ['type' => 'html', 'label' => 'cf.show_if', 'fn' => fn(array $r) => $r['show_if'] ? '<code>' . e($r['show_if']) . '</code>' : '—'],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'bool'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        $entity = $old['entity'] ?? (string) ($data['entity'] ?? '');
        if (!isset(CustomFields::entities()[$entity])) {
            return t('msg.invalid_value') . ' (entity)';
        }
        if (!$old) {
            $code = (string) ($data['code'] ?? '');
            if (!preg_match('/^[a-z][a-z0-9_]{1,39}$/', $code)) {
                return t('msg.invalid_value') . ' (code)';
            }
            if (Repo::val('SELECT COUNT(*) FROM com_customfield_fields WHERE entity = ? AND code = ?', [$entity, $code])) {
                return t('msg.duplicate');
            }
        }
        if ($data['field_type'] === 'select' && !CustomFields::options(['options' => (string) ($data['options'] ?? '')])) {
            return t('cf.err.options');
        }
        if (!empty($data['show_if'])) {
            $c = CustomFields::cond($data['show_if']);
            $self = $old['code'] ?? (string) $data['code'];
            if (!$c || $c[0] === $self || !Repo::val('SELECT COUNT(*) FROM com_customfield_fields WHERE entity = ? AND code = ? AND deleted_at IS NULL', [$entity, $c[0]])) {
                return t('cf.err.show_if');
            }
        }
        $data['sort_order'] = max(-999, min(999, (int) $data['sort_order']));
        if (!empty($data['default_value']) && $data['field_type'] === 'select' && !in_array($data['default_value'], CustomFields::options(['options' => (string) $data['options']]), true)) {
            return t('cf.err.default');
        }
        return null;
    }
}
