<?php
declare(strict_types=1);

namespace App\Modules\Sys_cache\Controllers;

use App\Core\BaseController;
use App\Core\Cache\Cache;
use App\Core\Logger;
use App\Core\Repo;

/** Du lieu dang nam trong cache: xem theo ns (khoa, dung luong, han dung), xoa tung muc. */
class EntriesController extends BaseController
{
    protected string $permFunc = 'entries';

    public function indexAction()
    {
        $scan = Cache::scan(false);
        $ns = (string) $this->request->getQuery('ns', 'string', '');
        if (!Cache::validNs($ns) || !isset($scan[$ns])) {
            $ns = (string) (array_key_first($scan) ?? '');
        }
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        $list = ($ns !== '' && (Cache::registry()[$ns]['driver'] ?? '') !== 'lang') ? Cache::entries($ns) : [];
        if ($q !== '') {
            $list = array_values(array_filter($list, fn($e) => stripos($e['key'], $q) !== false));
        }
        $per = (int) di('config')['per_page'];
        $total = count($list);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($this->page(), $pages);
        $pg = ['rows' => array_slice($list, ($page - 1) * $per, $per), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
        $this->render('sys_cache/entries/index', ['title' => t('menu.cache_entries'), 'scan' => $scan, 'ns' => $ns, 'q' => $q, 'pg' => $pg, 'managed' => $ns !== '' && (Cache::registry()[$ns]['driver'] ?? '') === 'lang', 'canDel' => can('sys_cache.entries.delete')]);
    }

    public function deleteAction()
    {
        $ns = (string) $this->post('ns', '');
        if ($this->request->isPost() && Cache::forgetHash($ns, (string) $this->post('hash', ''))) {
            Logger::operation('delete', 'sys_cache entry ' . $ns);
            Cache::log('forget', $ns, 1, 0, 'manual', Repo::uid());
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys_cache/entries?ns=' . rawurlencode($ns));
    }
}
