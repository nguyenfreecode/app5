<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_masterdata\Svc;

/** Kiem tra tinh nhat quan va gop muc trung. */
class QualityController extends BaseController
{
    protected string $permFunc = 'quality';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['merge' => 'edit'];
    protected array $postOnly = ['merge'];
    private const MAX = 200;

    public function indexAction()
    {
        $this->render('sys_masterdata/quality/index', ['title' => t('menu.sys_masterdata_quality'), 'groups' => $this->duplicateGroups(), 'issues' => $this->issues()]);
    }

    private function duplicateGroups(): array
    {
        $out = [];
        // so theo collation utf8mb4_unicode_ci nen gom ca ten chi khac dau, hoa/thuong
        foreach (Repo::all(
            "SELECT i.catalog_id, c.code AS catalog_code, c.name AS catalog_name, IFNULL(i.parent_id, 0) AS pid, MIN(i.name) AS name
               FROM sys_masterdata_items i JOIN sys_masterdata_catalogs c ON c.id = i.catalog_id AND c.deleted_at IS NULL AND c.name_check <> 'off'
              WHERE i.deleted_at IS NULL GROUP BY i.catalog_id, c.code, c.name, IFNULL(i.parent_id, 0), i.name HAVING COUNT(*) > 1 LIMIT " . self::MAX) as $g) {
            $g['items'] = Repo::all('SELECT id, code, name, status FROM sys_masterdata_items WHERE catalog_id = ? AND IFNULL(parent_id, 0) = ? AND name = ? AND deleted_at IS NULL ORDER BY is_system DESC, id', [$g['catalog_id'], $g['pid'], $g['name']]);
            $out[] = $g;
        }
        return $out;
    }

    /** @return array<string,array<int,array{catalog:string,text:string,url:?string}>> khoa dich cua loai loi => cac dong */
    private function issues(): array
    {
        $out = [];
        $add = function (string $type, string $catalog, string $text, ?int $itemId = null) use (&$out) {
            if (count($out[$type] ?? []) < self::MAX) {
                $out[$type][] = ['catalog' => $catalog, 'text' => $text, 'url' => $itemId ? 'sys_masterdata/items/edit/' . $itemId : null];
            }
        };
        foreach (Repo::all(
            "SELECT i.id, i.code, i.name, c.code AS cat, p.code AS pcode FROM sys_masterdata_items i JOIN sys_masterdata_catalogs c ON c.id = i.catalog_id AND c.deleted_at IS NULL
               JOIN sys_masterdata_items p ON p.id = i.parent_id WHERE i.deleted_at IS NULL AND i.status = 'active' AND (p.status = 'inactive' OR p.deleted_at IS NOT NULL)") as $r) {
            $add('mdm.q.parent', $r['cat'], $r['code'] . ' · ' . $r['name'] . ' ← ' . $r['pcode'], (int) $r['id']);
        }
        foreach (Repo::all(
            "SELECT r.code AS rcode, f.code AS cat, a.code AS acode, b.code AS bcode, a.id FROM sys_masterdata_relations x JOIN sys_masterdata_reltypes r ON r.id = x.reltype_id AND r.deleted_at IS NULL
               JOIN sys_masterdata_items a ON a.id = x.from_item_id JOIN sys_masterdata_items b ON b.id = x.to_item_id JOIN sys_masterdata_catalogs f ON f.id = a.catalog_id
              WHERE x.deleted_at IS NULL AND (a.deleted_at IS NOT NULL OR b.deleted_at IS NOT NULL OR a.status = 'inactive' OR b.status = 'inactive')") as $r) {
            $add('mdm.q.relation', $r['cat'], $r['rcode'] . ': ' . $r['acode'] . ' → ' . $r['bcode'], (int) $r['id']);
        }
        $languages = di('lang')->languages();
        foreach (Svc::catalogs() as $c) {
            $attrs = Svc::attrs((int) $c['id']);
            $items = Repo::all(
                "SELECT i.id, i.code, i.name, i.attributes, (SELECT COUNT(*) FROM sys_masterdata_item_names n WHERE n.item_id = i.id AND n.deleted_at IS NULL) AS names
                   FROM sys_masterdata_items i WHERE i.catalog_id = ? AND i.deleted_at IS NULL AND i.status = 'active' ORDER BY i.code", [$c['id']]);
            foreach ($items as $i) {
                $label = $i['code'] . ' · ' . $i['name'];
                if (!Svc::matchesPattern($c, $i['code'])) {
                    $add('mdm.q.pattern', $c['code'], $label, (int) $i['id']);
                }
                $values = (array) json_decode((string) $i['attributes'], true);
                foreach ($attrs as $a) {
                    if ((int) $a['is_required'] && (string) ($values[$a['code']] ?? '') === '') {
                        $add('mdm.q.required', $c['code'], $label . ' — ' . $a['label'], (int) $i['id']);
                    }
                }
                // ten goc la mot ngon ngu, can ban dich cho cac ngon ngu con lai
                if ((int) $i['names'] < count($languages) - 1) {
                    $add('mdm.q.translation', $c['code'], $label, (int) $i['id']);
                }
            }
        }
        foreach (Svc::usageMap() as $cat => $uses) {
            foreach ($uses as [$table, $col, $match]) {
                $field = $match === 'name' ? 'name' : 'code';
                foreach (Repo::all(
                    "SELECT b.`$col` AS v, COUNT(*) AS n FROM `$table` b WHERE b.deleted_at IS NULL AND b.`$col` IS NOT NULL AND b.`$col` <> ''
                        AND NOT EXISTS (SELECT 1 FROM sys_masterdata_items i JOIN sys_masterdata_catalogs c ON c.id = i.catalog_id AND c.code = ? WHERE i.deleted_at IS NULL
                                           AND LOWER(i.`$field`) COLLATE utf8mb4_bin = LOWER(b.`$col`) COLLATE utf8mb4_bin)
                      GROUP BY b.`$col` LIMIT " . self::MAX, [$cat]) as $r) {
                    $add('mdm.q.unknown', $cat, $table . '.' . $col . ' = "' . $r['v'] . '" (' . $r['n'] . ')');
                }
            }
        }
        return $out;
    }

    public function mergeAction()
    {
        $dst = $this->request->isPost() ? (int) $this->request->getPost('into', 'int', 0) : 0;
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('ids')), fn($i) => $i > 0 && $i !== $dst)));
        if (!$dst || !$ids) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect('sys_masterdata/quality');
        }
        try {
            Logger::operation('update', 'sys_masterdata merge #' . implode(',#', $ids) . ' -> #' . $dst);
            Repo::tx(function () use ($ids, $dst) {
                foreach ($ids as $id) {
                    Svc::merge($id, $dst);
                }
            });
            $this->flash('success', t('mdm.merged'));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('sys_masterdata/quality');
    }
}
