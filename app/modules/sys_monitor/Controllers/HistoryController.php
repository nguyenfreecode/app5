<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Lich su so do tai nguyen (CPU/RAM/o dia/CSDL), loc theo khoang thoi gian + bieu do. */
class HistoryController extends BaseController
{
    protected string $permFunc = 'history';

    public function indexAction()
    {
        $from = (string) $this->request->getQuery('from', 'string', date('Y-m-d', time() - 86400));
        $to = (string) $this->request->getQuery('to', 'string', date('Y-m-d'));
        $from = preg_match('/^\d{4}-\d\d-\d\d$/', $from) ? $from : date('Y-m-d', time() - 86400);
        $to = preg_match('/^\d{4}-\d\d-\d\d$/', $to) ? $to : date('Y-m-d');
        $w = ['m.sampled_at >= ?', 'm.sampled_at <= ?'];
        $b = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $pg = Repo::page('m.*', 'sys_monitor_metrics m', $w, $b, 'm.id DESC', $this->page());
        // bieu do: toi da ~200 diem (gop theo nhom)
        $n = (int) Repo::val('SELECT COUNT(*) FROM sys_monitor_metrics m WHERE ' . implode(' AND ', $w), $b);
        $g = max(1, (int) ceil($n / 200));
        $chart = Repo::all("SELECT MIN(sampled_at) t, AVG(cpu_pct) cpu, AVG(100 * mem_used / NULLIF(mem_total, 0)) mem, AVG(100 * (disk_total - disk_free) / NULLIF(disk_total, 0)) disk, AVG(db_ms) db
            FROM sys_monitor_metrics m WHERE " . implode(' AND ', $w) . " GROUP BY FLOOR(m.id / $g) ORDER BY t", $b);
        $this->render('sys_monitor/history/index', ['title' => t('menu.mon_history'), 'pg' => $pg, 'from' => $from, 'to' => $to, 'chart' => $chart]);
    }
}
