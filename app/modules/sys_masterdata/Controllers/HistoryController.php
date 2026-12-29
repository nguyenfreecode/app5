<?php
declare(strict_types=1);

namespace App\Modules\Sys_masterdata\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Lich su thay doi danh muc: doc Data Change Log (sys_log) cua cac bang sys_masterdata. */
class HistoryController extends BaseController
{
    protected string $permFunc = 'history';

    public const TABLES = ['sys_masterdata_catalogs', 'sys_masterdata_attrs', 'sys_masterdata_items', 'sys_masterdata_item_names', 'sys_masterdata_reltypes', 'sys_masterdata_relations', 'sys_masterdata_catalog_roles'];

    public function indexAction()
    {
        $table = (string) $this->request->getQuery('table', 'string', '');
        $record = (int) $this->request->getQuery('record', 'int', 0);
        $user = trim((string) $this->request->getQuery('user', 'string', ''));
        [$ph, $bind] = Repo::in(in_array($table, self::TABLES, true) ? [$table] : self::TABLES);
        $where = ["l.table_name IN ($ph)"];
        if ($record) {
            $where[] = 'l.record_id = ?';
            $bind[] = (string) $record;
        }
        if ($user !== '') {
            $where[] = 'l.username LIKE ?';
            $bind[] = '%' . Repo::likeEscape($user) . '%';
        }
        $pg = Repo::page('l.*', 'sys_log_data_logs l', $where, $bind, 'l.id DESC', $this->page());
        $this->render('sys_masterdata/history/index', ['title' => t('menu.sys_masterdata_history'), 'pg' => $pg, 'table' => $table, 'record' => $record, 'user' => $user, 'tables' => self::TABLES]);
    }
}
