<?php
declare(strict_types=1);

namespace App\Modules\Sys_api\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

/** Lich su goi API, hieu suat va loi. */
class LogsController extends BaseController
{
    protected string $permFunc = 'logs';

    public function indexAction()
    {
        $from = (string) $this->request->getQuery('from', 'string', date('Y-m-d', time() - 6 * 86400));
        $to = (string) $this->request->getQuery('to', 'string', date('Y-m-d'));
        $key = (int) $this->request->getQuery('key', 'int', 0);
        $api = (int) $this->request->getQuery('api', 'int', 0);
        $cls = (string) $this->request->getQuery('cls', 'string', '');
        $where = ['l.created_at >= ?', 'l.created_at < ?'];
        $b = [date('Y-m-d 00:00:00', strtotime($from) ?: time()), date('Y-m-d 00:00:00', (strtotime($to) ?: time()) + 86400)];
        if ($key) {
            $where[] = 'l.key_id = ?';
            $b[] = $key;
        }
        if ($api) {
            $where[] = 'l.api_id = ?';
            $b[] = $api;
        }
        if ($cls === 'err') {
            $where[] = 'l.status >= 400';
        } elseif ($cls === 'ok') {
            $where[] = 'l.status < 400';
        }
        $w = implode(' AND ', $where);
        $sum = Repo::one("SELECT COUNT(*) n, SUM(status >= 400) err, SUM(status = 429) rl, ROUND(AVG(ms)) avg_ms, MAX(ms) max_ms, SUM(bytes) bytes FROM sys_api_logs l WHERE $w", $b);
        $byApi = Repo::all("SELECT a.code, a.version, COUNT(*) n, ROUND(AVG(l.ms)) avg_ms, SUM(l.status >= 400) err FROM sys_api_logs l JOIN sys_api_apis a ON a.id = l.api_id WHERE $w GROUP BY a.id, a.code, a.version ORDER BY n DESC LIMIT 10", $b);
        $byDay = Repo::all("SELECT DATE(l.created_at) d, COUNT(*) n FROM sys_api_logs l WHERE $w GROUP BY DATE(l.created_at) ORDER BY d", $b);
        $pg = Repo::page('l.*, k.name AS key_name, k.key_prefix, a.code AS api_code, a.version AS api_version', 'sys_api_logs l LEFT JOIN sys_api_keys k ON k.id = l.key_id LEFT JOIN sys_api_apis a ON a.id = l.api_id', $where, $b, 'l.id DESC', $this->page());
        $this->render('sys_api/logs/index', ['title' => t('menu.api_logs'), 'pg' => $pg, 'sum' => $sum, 'byApi' => $byApi, 'byDay' => $byDay, 'from' => $from, 'to' => $to, 'key' => $key, 'api' => $api, 'cls' => $cls,
            'keys' => Repo::all('SELECT id, name FROM sys_api_keys ORDER BY name'), 'apis' => Repo::all('SELECT id, code, version FROM sys_api_apis ORDER BY code, version')]);
    }
}
