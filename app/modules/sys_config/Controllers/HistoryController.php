<?php
declare(strict_types=1);

namespace App\Modules\Sys_config\Controllers;

use App\Core\BaseController;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_config\Svc;

/** Lich su thay doi cau hinh va khoi phuc (mot muc hoac ca dot luu). */
class HistoryController extends BaseController
{
    protected string $permFunc = 'history';
    protected array $actionPerm = ['restore' => 'edit'];

    public function indexAction()
    {
        [$where, $bind] = $this->visible();
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        if ($q !== '') {
            $where[] = 'h.param_key LIKE ?';
            $bind[] = '%' . Repo::likeEscape($q) . '%';
        }
        $type = (string) $this->request->getQuery('scope', 'string', '');
        if (in_array($type, Svc::SCOPES, true)) {
            $where[] = 'h.scope_type = ?';
            $bind[] = $type;
        }
        $pg = Repo::page(
            'h.*, n.name AS node_name, tu.username AS target_name, cu.username AS changed_name',
            'sys_config_history h LEFT JOIN sys_org_nodes n ON n.id = h.node_id LEFT JOIN sys_user_users tu ON tu.id = h.user_id LEFT JOIN sys_user_users cu ON cu.id = h.changed_by',
            $where, $bind, 'h.id DESC', $this->page(), 20);
        $labels = [];
        foreach (Config::params() as $k => $p) {
            $labels[$k] = Svc::label($p);
        }
        $this->render('sys_config/history/index', ['title' => t('menu.sys_config_history'), 'pg' => $pg, 'q' => $q, 'type' => $type,
            'labels' => $labels, 'canRestore' => can('sys_config.history.edit') && can('sys_config.values.edit')]);
    }

    public function restoreAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_config/history');
        }
        [$where, $bind] = $this->visible();
        $batch = (string) $this->post('batch', '');
        $where[] = $batch !== '' ? 'h.batch_id = ?' : 'h.id = ?';
        $bind[] = $batch !== '' ? $batch : (int) $this->post('id');
        $rows = Repo::all('SELECT h.* FROM sys_config_history h WHERE ' . implode(' AND ', $where) . ' ORDER BY h.id DESC', $bind);
        // ca dot: phai thay du moi dong thi moi khoi phuc
        if (!$rows || ($batch !== '' && count($rows) !== (int) Repo::val('SELECT COUNT(*) FROM sys_config_history WHERE batch_id = ?', [$batch]))) {
            $this->flash('danger', t('msg.not_found'));
            return $this->redirect('sys_config/history');
        }
        Logger::operation('restore', 'sys_config ' . ($batch !== '' ? 'batch ' . $batch : 'history#' . $rows[0]['id']));
        try {
            $n = Svc::restore($rows);
            $this->flash('success', t('sys_config.restored', ['n' => $n]));
        } catch (\RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        return $this->redirect('sys_config/history');
    }

    /** Pham vi toan he thong thay tat ca; con lai chi thay don vi / nguoi dung trong pham vi cua minh. */
    private function visible(): array
    {
        $nodes = di('acl')->scope('sys_config.history.view');
        if ($nodes === null) {
            return [['1=1'], []];
        }
        [$ph, $b] = Repo::in($nodes);
        return [["(h.node_id IN ($ph) OR EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = h.user_id AND un.node_id IN ($ph)))"], array_merge($b, $b)];
    }
}
