<?php
declare(strict_types=1);

namespace App\Modules\Sys_monitor\Controllers;

use App\Core\BaseController;
use App\Core\Monitor\Monitor;
use App\Core\Repo;

/** Bang dieu khien thoi gian thuc: tai nguyen, CSDL, ung dung, su co dang mo. */
class DashboardController extends BaseController
{
    protected string $permFunc = 'dashboard';
    protected array $actionPerm = ['live' => 'view'];

    public function indexAction()
    {
        Monitor::seedChecks();
        $series = Repo::all('SELECT sampled_at, cpu_pct, mem_total, mem_used, db_ms, avg_ms, req_count FROM sys_monitor_metrics ORDER BY id DESC LIMIT 60');
        $this->render('sys_monitor/dashboard/index', ['title' => t('menu.mon_dashboard'), 'ver' => Monitor::version(), 'series' => array_reverse($series),
            'refresh' => max(2, (int) Monitor::setting('refresh_sec', '5')), 'lastTick' => (int) Monitor::setting('last_tick', '0')]);
    }

    public function liveAction()
    {
        $s = Monitor::live();
        // danh gia khong nhanh hon 1 lan/phut (cron van la nguon chinh)
        $last = Repo::val('SELECT MAX(last_checked_at) FROM sys_monitor_checks');
        if (!$last || time() - strtotime((string) $last) > 60) {
            Monitor::evaluate($s);
        }
        $checks = Repo::all("SELECT code, category, unit, warn_value, crit_value, last_level, last_val, last_message, enabled FROM sys_monitor_checks WHERE deleted_at IS NULL ORDER BY id");
        foreach ($checks as &$c) {
            $c['title'] = t('mon.chk.' . $c['code']);
        }
        $open = Repo::all("SELECT id, check_code, severity, message, opened_at FROM sys_monitor_incidents WHERE status <> 'resolved' AND deleted_at IS NULL ORDER BY severity DESC, id DESC LIMIT 10");
        foreach ($open as &$o) {
            $o['title'] = t('mon.chk.' . $o['check_code']);
            $o['opened_at'] = fmt_datetime($o['opened_at']);
        }
        $this->response->setJsonContent(['snap' => $s, 'checks' => $checks, 'open' => $open, 'tick' => (int) Monitor::setting('last_tick', '0'), 'now' => time()])->send();
        exit;
    }
}
