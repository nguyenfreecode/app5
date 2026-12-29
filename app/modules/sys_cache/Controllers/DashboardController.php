<?php
declare(strict_types=1);

namespace App\Modules\Sys_cache\Controllers;

use App\Core\BaseController;
use App\Core\Cache\Cache;
use App\Core\Logger;
use App\Core\Repo;

/** Tong quan bo nho dem: dung luong, ti le trung, thoi gian tiet kiem; xoa/lam moi thu cong. */
class DashboardController extends BaseController
{
    protected string $permFunc = 'dashboard';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['flush' => 'delete', 'flushall' => 'delete', 'sweep' => 'delete', 'warm' => 'delete'];

    public function indexAction()
    {
        Cache::ensureNamespaces();
        Cache::flushStats();
        $range = (string) $this->request->getQuery('range', 'string', '24h');
        $days = $range === '7d' ? 7 : ($range === '30d' ? 30 : 1);
        $range = $days === 7 ? '7d' : ($days === 30 ? '30d' : '24h');
        $scan = Cache::scan();
        $st = [];
        foreach (Repo::all('SELECT ns, SUM(hits) h, SUM(misses) m, SUM(writes) w, SUM(saved_ms) s FROM sys_cache_stats WHERE bucket >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY ns', [$days]) as $r) {
            $st[$r['ns']] = $r;
        }
        $pol = Repo::all('SELECT * FROM sys_cache_namespaces WHERE deleted_at IS NULL ORDER BY builtin DESC, code');
        $series = Repo::all($days > 1
            ? 'SELECT DATE_FORMAT(bucket, \'%m-%d\') lbl, SUM(hits) h, SUM(misses) m FROM sys_cache_stats WHERE bucket >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY lbl ORDER BY lbl'
            : 'SELECT DATE_FORMAT(bucket, \'%H:00\') lbl, SUM(hits) h, SUM(misses) m FROM sys_cache_stats WHERE bucket >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY bucket ORDER BY bucket', [$days]);
        $tot = ['entries' => 0, 'bytes' => 0, 'expired' => 0];
        foreach ($scan as $s) {
            $tot['entries'] += $s['entries'];
            $tot['bytes'] += $s['bytes'];
            $tot['expired'] += $s['expired'];
        }
        $h = array_sum(array_column($st, 'h'));
        $m = array_sum(array_column($st, 'm'));
        $this->render('sys_cache/dashboard/index', ['title' => t('menu.cache_dashboard'), 'scan' => $scan, 'st' => $st, 'pol' => $pol, 'series' => $series, 'tot' => $tot, 'range' => $range,
            'hits' => (int) $h, 'misses' => (int) $m, 'saved' => (int) array_sum(array_column($st, 's')), 'maxMb' => (int) Cache::setting('max_mb', '200'), 'enabled' => Cache::enabled(),
            'canDel' => can('sys_cache.dashboard.delete'), 'reg' => Cache::registry()]);
    }

    public function flushAction()
    {
        $ns = (string) $this->post('ns', '');
        if ($this->request->isPost() && Cache::validNs($ns)) {
            Logger::operation('delete', 'sys_cache flush ' . $ns);
            [$n] = Cache::flush($ns, 'manual', Repo::uid());
            $this->flash('success', t('cache.flushed', ['n' => $n]));
        }
        return $this->redirect('sys_cache/dashboard');
    }

    public function flushallAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('delete', 'sys_cache flush all');
            [$n] = Cache::flushAll('manual', Repo::uid());
            $this->flash('success', t('cache.flushed', ['n' => $n]));
        }
        return $this->redirect('sys_cache/dashboard');
    }

    public function sweepAction()
    {
        if ($this->request->isPost()) {
            Logger::operation('delete', 'sys_cache sweep');
            $r = Cache::sweep('manual', Repo::uid());
            $this->flash('success', t('cache.swept', ['n' => $r['expired'] + $r['evicted']]));
        }
        return $this->redirect('sys_cache/dashboard');
    }

    public function warmAction()
    {
        $ns = (string) $this->post('ns', '');
        if ($this->request->isPost() && Cache::validNs($ns)) {
            Logger::operation('update', 'sys_cache warm ' . $ns);
            $ok = Cache::warm($ns, 'manual', Repo::uid());
            $this->flash($ok ? 'success' : 'warning', t($ok ? 'cache.warmed' : 'cache.no_warm'));
        }
        return $this->redirect('sys_cache/dashboard');
    }
}
