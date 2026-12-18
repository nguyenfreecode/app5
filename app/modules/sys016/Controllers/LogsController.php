<?php
declare(strict_types=1);

namespace App\Modules\Sys016\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Nhat ky tim kiem + thong ke: tu khoa pho bien, tu khoa khong co ket qua, thoi gian xu ly. */
class LogsController extends BaseController
{
    protected string $permFunc = 'logs';

    public function indexAction()
    {
        $days = max(1, min(365, (int) $this->request->getQuery('days', 'int', 30)));
        $from = date('Y-m-d H:i:s', time() - $days * 86400);
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $where = ['l.created_at >= ?'];
        $b = [$from];
        if ($q !== '') {
            $where[] = 'l.keyword LIKE ?';
            $b[] = '%' . Repo::likeEscape($q) . '%';
        }
        $pg = Repo::page('l.*, u.username', 'sys016logs l LEFT JOIN sys003users u ON u.id = l.user_id', $where, $b, 'l.id DESC', $this->page());
        $top = Repo::all('SELECT keyword, COUNT(*) c, ROUND(AVG(result_count)) avg_r FROM sys016logs WHERE created_at >= ? GROUP BY keyword ORDER BY c DESC LIMIT 10', [$from]);
        $zero = Repo::all('SELECT keyword, COUNT(*) c FROM sys016logs WHERE created_at >= ? AND result_count = 0 GROUP BY keyword ORDER BY c DESC LIMIT 10', [$from]);
        $st = Repo::one('SELECT COUNT(*) n, ROUND(AVG(duration_ms)) avg_ms, MAX(duration_ms) max_ms FROM sys016logs WHERE created_at >= ?', [$from]);
        $this->render('sys016/logs/index', ['title' => t('menu.search_logs'), 'pg' => $pg, 'top' => $top, 'zero' => $zero, 'st' => $st, 'days' => $days, 'q' => $q]);
    }
}
