<?php
declare(strict_types=1);

namespace App\Modules\Com_search\Controllers;

use App\Core\BaseController;
use App\Core\Repo;
use App\Core\Search\Search;

/** Trang tim kiem tap trung: tu khoa/ma, che do (thong minh, chinh xac, chua, nang cao), bo loc, goi y, luu tim kiem. */
class SearchController extends BaseController
{
    protected string $permFunc = 'search';
    protected array $actionPerm = ['suggest' => 'view', 'save' => 'view'];

    private function uid(): int
    {
        return (int) di('auth')->id();
    }

    public function indexAction()
    {
        $r = $this->request;
        $q = trim((string) $r->getQuery('q', 'string', ''));
        $mode = (string) $r->getQuery('mode', 'string', 'smart');
        $ents = array_values(array_filter((array) $r->getQuery('e', null, []), fn($x) => is_string($x) && preg_match('/^[a-z_]{1,30}$/', $x)));
        $p = ['q' => mb_substr($q, 0, 200), 'mode' => $mode, 'entities' => $ents, 'node' => (int) $r->getQuery('node', 'int', 0), 'from' => (string) $r->getQuery('from', 'string', ''), 'to' => (string) $r->getQuery('to', 'string', ''),
              'sort' => (string) $r->getQuery('sort', 'string', 'relevance'), 'page' => (int) $r->getQuery('page', 'int', 1), 'size' => (int) Search::setting('page_size', '10')];
        $big = Search::ensureIndexed();
        $big = can('com_search.sources.edit') ? $big : [];
        $searched = $q !== '' || $p['node'] || $p['from'] !== '' || $p['to'] !== '' || $ents;
        $res = $searched ? Search::search($p, $this->uid()) : null;
        if ($res && $q !== '' && $p['page'] <= 1) {
            Search::log($this->uid(), $q, $p['mode'], $ents, $res['total'], $res['ms']);
        }
        [$sw, $sb] = di('acl')->scopeSql('sys_org.nodes.view', 'n.id');
        $nodes = Repo::all("SELECT n.id, n.code, n.name FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb);
        $this->render('com_search/search/index', ['title' => t('menu.search_page'), 'q' => $q, 'p' => $p, 'res' => $res, 'allowed' => Search::allowed(), 'nodes' => $nodes, 'big' => $big,
            'saved' => Repo::all('SELECT id, name, query_string FROM com_search_saved WHERE user_id = ? AND deleted_at IS NULL ORDER BY name LIMIT 20', [$this->uid()]), 'canSave' => can('com_search.saved.add'),
            'qs' => (string) $_SERVER['QUERY_STRING']]);
    }

    public function suggestAction()
    {
        $items = Search::setting('suggest_enabled', '1') === '1' ? Search::suggest((string) $this->request->getQuery('q', 'string', ''), $this->uid()) : [];
        $this->response->setJsonContent($items)->send();
        exit;
    }
}
