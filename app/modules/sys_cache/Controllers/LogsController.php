<?php
declare(strict_types=1);

namespace App\Modules\Sys_cache\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Lich su xoa / lam moi / don dep cache. */
class LogsController extends BaseController
{
    protected string $permFunc = 'logs';

    public function indexAction()
    {
        $where = [];
        $b = [];
        $a = (string) $this->request->getQuery('action', 'string', '');
        $tr = (string) $this->request->getQuery('trigger', 'string', '');
        $ns = (string) $this->request->getQuery('ns', 'string', '');
        if (in_array($a, ['flush', 'sweep', 'warm', 'forget'], true)) {
            $where[] = 'l.action = ?';
            $b[] = $a;
        }
        if (in_array($tr, ['manual', 'auto', 'system', 'table'], true)) {
            $where[] = 'l.trigger_type = ?';
            $b[] = $tr;
        }
        if (preg_match('/^[a-z0-9_.*-]{1,40}$/', $ns)) {
            $where[] = 'l.ns = ?';
            $b[] = $ns;
        }
        $pg = Repo::page('l.*, u.username', 'sys_cache_logs l LEFT JOIN sys_user_users u ON u.id = l.user_id', $where, $b, 'l.id DESC', $this->page());
        $this->render('sys_cache/logs/index', ['title' => t('menu.cache_logs'), 'pg' => $pg, 'a' => $a, 'tr' => $tr, 'ns' => $ns]);
    }
}
