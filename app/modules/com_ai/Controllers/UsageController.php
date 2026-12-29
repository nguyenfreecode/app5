<?php
declare(strict_types=1);

namespace App\Modules\Com_ai\Controllers;

use App\Core\Ai\Ai;
use App\Core\BaseController;
use App\Core\Repo;

/** Lich su su dung & chi phi AI: nguoi dung xem cua minh, quan tri toan quyen xem tat ca. */
class UsageController extends BaseController
{
    protected string $permFunc = 'usage';

    public function indexAction()
    {
        $uid = (int) di('auth')->id();
        $all = di('acl')->isSuper();
        $where = ['1=1'];
        $b = [];
        if (!$all) {
            $where[] = 'u.user_id = ?';
            $b[] = $uid;
        }
        $from = (string) $this->request->getQuery('from', 'string', date('Y-m-01'));
        $to = (string) $this->request->getQuery('to', 'string', '');
        $feat = (string) $this->request->getQuery('feature', 'string', '');
        $mid = (int) $this->request->getQuery('model', 'int', 0);
        $st = (string) $this->request->getQuery('status', 'string', '');
        $usr = $all ? (int) $this->request->getQuery('user', 'int', 0) : 0;
        if (preg_match('/^\d{4}-\d\d-\d\d$/', $from)) {
            $where[] = 'u.created_at >= ?';
            $b[] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d\d-\d\d$/', $to)) {
            $where[] = 'u.created_at <= ?';
            $b[] = $to . ' 23:59:59';
        }
        if (in_array($feat, ['chat', 'analysis', 'extract', 'test'], true)) {
            $where[] = 'u.feature = ?';
            $b[] = $feat;
        }
        if (in_array($st, ['ok', 'error', 'blocked'], true)) {
            $where[] = 'u.status = ?';
            $b[] = $st;
        }
        if ($mid) {
            $where[] = 'u.model_id = ?';
            $b[] = $mid;
        }
        if ($usr) {
            $where[] = 'u.user_id = ?';
            $b[] = $usr;
        }
        $w = implode(' AND ', $where);
        $sum = Repo::one("SELECT COUNT(*) n, COALESCE(SUM(u.tokens_in),0) ti, COALESCE(SUM(u.tokens_out),0) tout, COALESCE(SUM(u.cost),0) c, COALESCE(SUM(u.status='error'),0) err, COALESCE(SUM(u.status='blocked'),0) blk FROM com_ai_usage u WHERE $w", $b);
        $byModel = Repo::all("SELECT COALESCE(m.name, '-') name, COUNT(*) n, SUM(u.tokens_in + u.tokens_out) tok, SUM(u.cost) c FROM com_ai_usage u LEFT JOIN com_ai_models m ON m.id = u.model_id WHERE $w GROUP BY m.id, m.name ORDER BY c DESC, n DESC", $b);
        $byUser = $all ? Repo::all("SELECT COALESCE(us.username, '-') name, COUNT(*) n, SUM(u.tokens_in + u.tokens_out) tok, SUM(u.cost) c FROM com_ai_usage u LEFT JOIN sys_user_users us ON us.id = u.user_id WHERE $w GROUP BY u.user_id, us.username ORDER BY c DESC, n DESC LIMIT 15", $b) : [];
        $byDay = Repo::all("SELECT DATE(u.created_at) d, COUNT(*) n, SUM(u.cost) c FROM com_ai_usage u WHERE $w GROUP BY d ORDER BY d DESC LIMIT 31", $b);
        $pg = Repo::page('u.*, us.username, m.name AS model_name', 'com_ai_usage u LEFT JOIN sys_user_users us ON us.id = u.user_id LEFT JOIN com_ai_models m ON m.id = u.model_id', $where, $b, 'u.id DESC', $this->page());
        $this->render('com_ai/usage/index', ['title' => t('menu.ai_usage'), 'pg' => $pg, 'sum' => $sum, 'byModel' => $byModel, 'byUser' => $byUser, 'byDay' => array_reverse($byDay), 'all' => $all, 'from' => $from, 'to' => $to, 'feat' => $feat, 'st' => $st, 'mid' => $mid, 'usr' => $usr,
            'models' => Repo::all('SELECT id, name FROM com_ai_models ORDER BY name'), 'users' => $all ? Repo::all('SELECT id, username FROM sys_user_users WHERE deleted_at IS NULL ORDER BY username') : [], 'cur' => Ai::setting('currency', 'USD'),
            'quota' => Ai::quota($uid), 'used' => Ai::used($uid)]);
    }
}
