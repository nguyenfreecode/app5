<?php
declare(strict_types=1);

namespace App\Core\CustomFields;

use App\Core\Repo;

/** Truong du lieu tuy chinh (com_customfield): luu o bang com_customfield_values, khong doi cau truc bang nghiep vu. */
final class CustomFields
{
    public const TYPES = ['text', 'textarea', 'number', 'date', 'select', 'checkbox', 'email', 'phone'];

    public static function entities(): array
    {
        return (array) require APP_PATH . '/config/customfields.php';
    }

    public static function fields(string $entity): array
    {
        if (!isset(self::entities()[$entity])) {
            return [];
        }
        return Repo::all('SELECT * FROM com_customfield_fields WHERE entity = ? AND enabled = 1 AND deleted_at IS NULL ORDER BY sort_order, id', [$entity]);
    }

    public static function options(array $f): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $f['options']))));
    }

    /** Gia tri hien co: field_id => value. */
    public static function values(string $entity, int $recordId): array
    {
        if (!$recordId) {
            return [];
        }
        $rows = Repo::all('SELECT v.field_id, v.field_value FROM com_customfield_values v JOIN com_customfield_fields f ON f.id = v.field_id WHERE f.entity = ? AND v.record_id = ?', [$entity, $recordId]);
        return array_column($rows, 'field_value', 'field_id');
    }

    /** Dieu kien hien thi "ma=gia tri" hoac "ma!=gia tri". @return array{0:string,1:bool,2:string}|null */
    public static function cond(?string $s): ?array
    {
        return preg_match('/^\s*([a-z][a-z0-9_]{0,39})\s*(!?=)\s*(.{0,100}?)\s*$/', (string) $s, $m) ? [$m[1], $m[2] === '!=', $m[3]] : null;
    }

    public static function visible(array $f, array $byCode): bool
    {
        $c = self::cond($f['show_if']);
        if (!$c) {
            return true;
        }
        $cur = (string) ($byCode[$c[0]] ?? '');
        return $c[1] ? $cur !== $c[2] : $cur === $c[2];
    }

    /** Lay gia tri theo ma tu mang POST (cf[ma]); checkbox khong gui = 0. */
    private static function posted(array $fields, array $post): array
    {
        $o = [];
        foreach ($fields as $f) {
            $v = $post[$f['code']] ?? null;
            $o[$f['code']] = is_array($v) ? '' : ($f['field_type'] === 'checkbox' ? ($v ? '1' : '0') : trim((string) $v));
        }
        return $o;
    }

    /** Kiem tra; tra ve [loi[], gia tri da chuan hoa theo field_id]. Truong an do dieu kien se bi bo qua. */
    public static function validate(string $entity, array $post): array
    {
        $fields = self::fields($entity);
        $byCode = self::posted($fields, $post);
        $err = [];
        $out = [];
        foreach ($fields as $f) {
            if (!self::visible($f, $byCode)) {
                $out[(int) $f['id']] = null;
                continue;
            }
            $v = $byCode[$f['code']];
            $label = $f['label'];
            if ($v === '' || ($f['field_type'] === 'checkbox' && $v === '0' && !(int) $f['is_required'])) {
                if ((int) $f['is_required'] && $f['field_type'] !== 'checkbox') {
                    $err[] = $label . ': ' . t('msg.required');
                }
                $out[(int) $f['id']] = $f['field_type'] === 'checkbox' ? '0' : null;
                continue;
            }
            $ok = match ($f['field_type']) {
                'number' => is_numeric($v),
                'date' => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)),
                'email' => (bool) filter_var($v, FILTER_VALIDATE_EMAIL),
                'phone' => (bool) preg_match('/^[0-9+().\s-]{6,20}$/', $v),
                'select' => in_array($v, self::options($f), true),
                'checkbox' => in_array($v, ['0', '1'], true),
                default => true,
            };
            if (!$ok) {
                $err[] = $label . ': ' . t('msg.invalid_value');
            }
            if ($f['field_type'] === 'checkbox' && $v === '0' && (int) $f['is_required']) {
                $err[] = $label . ': ' . t('msg.required');
            }
            $out[(int) $f['id']] = mb_substr($v, 0, $f['field_type'] === 'textarea' ? 2000 : 300);
        }
        return [$err, $out];
    }

    public static function save(string $entity, int $recordId, array $post): void
    {
        [$err, $vals] = self::validate($entity, $post);
        if ($err) {
            return;
        }
        $uid = Repo::uid();
        foreach ($vals as $fid => $v) {
            if ($v === null) {
                Repo::exec('DELETE FROM com_customfield_values WHERE field_id = ? AND record_id = ?', [$fid, $recordId]);
            } else {
                Repo::exec('INSERT INTO com_customfield_values (field_id, record_id, field_value, updated_at, updated_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)', [$fid, $recordId, $v, date('Y-m-d H:i:s'), $uid]);
            }
        }
    }

    /** HTML cac o nhap (cf[ma]); $override: gia tri da nhap (khi form loi). */
    public static function render(string $entity, int $recordId, ?array $override = null): string
    {
        $fields = self::fields($entity);
        if (!$fields) {
            return '';
        }
        $cur = self::values($entity, $recordId);
        $h = '<hr><h6 class="text-muted mb-3"><i class="bi bi-ui-checks-grid"></i> ' . e(t('cf.section')) . '</h6>';
        foreach ($fields as $f) {
            $code = $f['code'];
            $val = $override !== null ? (string) ($override[$code] ?? '') : (array_key_exists((int) $f['id'], $cur) ? (string) $cur[(int) $f['id']] : (!$recordId ? (string) $f['default_value'] : ''));
            $name = 'cf[' . $code . ']';
            $id = 'cf_' . $code;
            $c = self::cond($f['show_if']);
            $attr = $c ? ' data-cf-dep="' . e($c[0]) . '" data-cf-neg="' . ($c[1] ? 1 : 0) . '" data-cf-val="' . e($c[2]) . '"' : '';
            $req = (int) $f['is_required'] ? ' required' : '';
            $lab = '<label class="form-label" for="' . $id . '">' . e($f['label']) . ((int) $f['is_required'] ? ' <span class="text-danger">*</span>' : '') . '</label>';
            switch ($f['field_type']) {
                case 'textarea': $in = '<textarea class="form-control" rows="3" maxlength="2000" id="' . $id . '" name="' . $name . '"' . $req . '>' . e($val) . '</textarea>'; break;
                case 'select':
                    $in = '<select class="form-select" id="' . $id . '" name="' . $name . '"' . $req . '><option value=""></option>';
                    foreach (self::options($f) as $o) {
                        $in .= '<option value="' . e($o) . '"' . ($o === $val ? ' selected' : '') . '>' . e($o) . '</option>';
                    }
                    $in .= '</select>';
                    break;
                case 'checkbox':
                    $in = '<div class="form-check"><input type="checkbox" class="form-check-input" id="' . $id . '" name="' . $name . '" value="1"' . ($val === '1' ? ' checked' : '') . '><label class="form-check-label" for="' . $id . '">' . e($f['label']) . '</label></div>';
                    $lab = '';
                    break;
                default:
                    $type = ['number' => 'number', 'date' => 'date', 'email' => 'email', 'phone' => 'tel'][$f['field_type']] ?? 'text';
                    $in = '<input class="form-control" type="' . $type . '"' . ($type === 'number' ? ' step="any"' : '') . ' maxlength="300" id="' . $id . '" name="' . $name . '" value="' . e($val) . '"' . $req . '>';
            }
            $h .= '<div class="mb-3 cf-row" data-cf-code="' . e($code) . '"' . $attr . '>' . $lab . $in . ($f['help_text'] ? '<div class="form-text">' . e($f['help_text']) . '</div>' : '') . '</div>';
        }
        return $h . self::script();
    }

    private static function script(): string
    {
        return '<script>(function(){var rows=[].slice.call(document.querySelectorAll(".cf-row"));function val(c){var el=document.querySelector("[name=\'cf["+c+"]\']");if(!el)return"";if(el.type==="checkbox")return el.checked?"1":"0";return el.value;}'
            . 'function upd(){rows.forEach(function(r){var d=r.getAttribute("data-cf-dep");if(!d)return;var m=val(d)===r.getAttribute("data-cf-val");var show=r.getAttribute("data-cf-neg")==="1"?!m:m;r.style.display=show?"":"none";[].slice.call(r.querySelectorAll("input,select,textarea")).forEach(function(i){i.disabled=!show;});});}'
            . 'document.addEventListener("input",upd);document.addEventListener("change",upd);upd();})();</script>';
    }

    public static function purgeRecord(string $entity, int $recordId): void
    {
        Repo::exec('DELETE v FROM com_customfield_values v JOIN com_customfield_fields f ON f.id = v.field_id WHERE f.entity = ? AND v.record_id = ?', [$entity, $recordId]);
    }
}
