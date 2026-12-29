<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Hieu suat xu ly: so yeu cau, thoi gian phan hoi trung binh/lon nhat, loi theo module + yeu cau cham. */
class PerformanceController extends BaseController
{
    protected string $permFunc = 'performance';

    public function indexAction()
    {
        $ranges = ['1h' => 3600, '24h' => 86400, '7d' => 604800];
        $r = (string) $this->request->getQuery('range', 'string', '24h');
        $r = isset($ranges[$r]) ? $r : '24h';
        $from = date('Y-m-d H:i:00', time() - $ranges[$r]);
        $mods = Repo::all('SELECT module, SUM(requests) req, SUM(total_ms) ms, MAX(max_ms) mx, SUM(errors) err, SUM(total_mem) mem FROM sys_monitor_perf WHERE bucket >= ? GROUP BY module ORDER BY ms DESC', [$from]);
        $step = $ranges[$r] <= 3600 ? 1 : ($ranges[$r] <= 86400 ? 15 : 120);
        $line = Repo::all("SELECT FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(bucket) / ?) * ?) t, SUM(requests) req, ROUND(SUM(total_ms) / NULLIF(SUM(requests), 0), 1) avg_ms, SUM(errors) err
            FROM sys_monitor_perf WHERE bucket >= ? GROUP BY t ORDER BY t", [$step * 60, $step * 60, $from]);
        $pg = Repo::page('s.*, u.username', 'sys_monitor_slow s LEFT JOIN sys_user_users u ON u.id = s.user_id', ['s.occurred_at >= ?'], [$from], 's.duration_ms DESC, s.id DESC', $this->page());
        $this->render('sys_monitor/performance/index', ['title' => t('menu.mon_performance'), 'range' => $r, 'ranges' => array_keys($ranges), 'mods' => $mods, 'line' => $line, 'pg' => $pg]);
    }
}
