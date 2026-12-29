<?php
declare(strict_types=1);

namespace App\Modules\Com_search\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Search\Search;

/** Quan ly nguon chi muc: bat/tat, lap chi muc tang dan hoac xay dung lai. */
class SourcesController extends BaseController
{
    protected string $permFunc = 'sources';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['toggle' => 'edit', 'reindex' => 'edit'];

    public function indexAction()
    {
        Search::ensureSources();
        $cfg = Search::config();
        $rows = [];
        foreach (Repo::all('SELECT * FROM com_search_sources ORDER BY entity') as $s) {
            if (!isset($cfg[$s['entity']])) {
                continue;
            }
            $ix = $cfg[$s['entity']]['index'];
            $s['label'] = $cfg[$s['entity']]['label'];
            $s['icon'] = $cfg[$s['entity']]['icon'];
            $s['src_count'] = (int) Repo::val("SELECT COUNT(*) FROM {$ix['from']} WHERE ({$ix['where']})");
            $rows[] = $s;
        }
        $this->render('com_search/sources/index', ['title' => t('menu.search_sources'), 'rows' => $rows, 'canEdit' => can('com_search.sources.edit'), 'total' => (int) Repo::val('SELECT COUNT(*) FROM com_search_index')]);
    }

    public function toggleAction()
    {
        $e = (string) $this->request->getPost('entity', 'string', '');
        if ($this->request->isPost() && isset(Search::config()[$e])) {
            Logger::operation('update', "com_search_sources $e toggle");
            Repo::exec('UPDATE com_search_sources SET enabled = 1 - enabled WHERE entity = ?', [$e]);
            $this->flash('success', t('msg.saved'));
        }
        return $this->redirect('com_search/sources');
    }

    public function reindexAction()
    {
        $e = (string) $this->request->getPost('entity', 'string', '');
        $full = (bool) $this->request->getPost('full');
        if (!$this->request->isPost()) {
            return $this->redirect('com_search/sources');
        }
        Logger::operation('update', "com_search reindex $e" . ($full ? ' full' : ''));
        $list = $e === 'all' ? array_keys(Search::config()) : (isset(Search::config()[$e]) ? [$e] : []);
        $n = 0;
        foreach ($list as $x) {
            $n += (int) Search::reindex($x, $full)['rows'];
        }
        $this->flash('success', t('srch.reindexed', ['n' => $n]));
        return $this->redirect('com_search/sources');
    }
}
