<?php
declare(strict_types=1);

namespace App\Modules\Com_file\Controllers;

use App\Core\CrudController;
use App\Core\Files;
use App\Core\Repo;

/** Loai tap tin: duoi cho phep + dung luong toi da. */
class TypesController extends CrudController
{
    protected string $table = 'com_file_types';
    protected string $permFunc = 'types';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.file_types';
    protected array $searchCols = ['t.code', 't.name', 't.extensions'];
    protected string $orderBy = 't.code';

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'extensions', 'label' => 'fl.extensions', 'required' => true, 'help' => 'help.fl_extensions'],
            ['name' => 'max_size_kb', 'label' => 'fl.max_size_kb', 'type' => 'number', 'required' => true, 'default' => 10240, 'help' => 'help.fl_max_size'],
            ['name' => 'description', 'label' => 'field.description', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'default' => 'active', 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')]],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'], ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'extensions', 'label' => 'fl.extensions'],
            ['type' => 'html', 'label' => 'fl.max_size_kb', 'fn' => fn(array $r) => e(Files::fmt((int) $r['max_size_kb'] * 1024))],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_.\-]{1,30}$/', (string) $data['code'])) {
            return t('msg.invalid_value') . ' (code)';
        }
        $ext = array_values(array_unique(array_filter(array_map(fn($x) => strtolower(trim(ltrim(trim($x), '.'))), explode(',', (string) $data['extensions'])))));
        foreach ($ext as $x) {
            if (!preg_match('/^[a-z0-9]{1,10}$/', $x)) {
                return t('msg.invalid_value') . ' (' . $x . ')';
            }
            if (in_array($x, ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py', 'rb', 'asp', 'aspx', 'jsp', 'exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'scr', 'vbs', 'vbe', 'ps1', 'sh', 'jar', 'htaccess', 'htpasswd', 'ini', 'lnk', 'so'], true)) {
                return t('fl.err.blocked_ext', ['ext' => $x]);
            }
            // moi duoi chi thuoc mot loai dang hoat dong
            $other = Repo::val("SELECT name FROM com_file_types WHERE status = 'active' AND deleted_at IS NULL AND id <> ? AND FIND_IN_SET(?, REPLACE(LOWER(extensions), ' ', ''))", [$old['id'] ?? 0, $x]);
            if ($other && ($data['status'] ?? 'active') === 'active') {
                return t('fl.err.ext_in_other_type', ['ext' => $x, 'type' => (string) $other]);
            }
        }
        $data['extensions'] = implode(',', $ext);
        $kb = (int) $data['max_size_kb'];
        if ($kb < 1 || $kb > 2097152 || (float) $data['max_size_kb'] != $kb) {
            return t('msg.invalid_value') . ' (size)';
        }
        $data['max_size_kb'] = $kb;
        return null;
    }

    protected function canDelete(array $row): ?string
    {
        return Repo::val('SELECT COUNT(*) FROM com_file_files WHERE type_id = ? AND deleted_at IS NULL', [$row['id']]) ? t('fl.err.type_in_use') : null;
    }
}
