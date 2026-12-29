<?php
declare(strict_types=1);

namespace App\Modules\Com_search\Controllers;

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
        $pg = Repo::page('l.*, u.username', 'com_search_logs l LEFT JOIN sys_user_users u ON u.id = l.user_id', $where, $b, 'l.id DESC', $this->page());
        $top = Repo::all('SELECT keyword, COUNT(*) c, ROUND(AVG(result_count)) avg_r FROM com_search_logs WHERE created_at >= ? GROUP BY keyword ORDER BY c DESC LIMIT 10', [$from]);
        $zero = Repo::all('SELECT keyword, COUNT(*) c FROM com_search_logs WHERE created_at >= ? AND result_count = 0 GROUP BY keyword ORDER BY c DESC LIMIT 10', [$from]);
        $st = Repo::one('SELECT COUNT(*) n, ROUND(AVG(duration_ms)) avg_ms, MAX(duration_ms) max_ms FROM com_search_logs WHERE created_at >= ?', [$from]);
        $this->render('com_search/logs/index', ['title' => t('menu.search_logs'), 'pg' => $pg, 'top' => $top, 'zero' => $zero, 'st' => $st, 'days' => $days, 'q' => $q]);
    }
}
