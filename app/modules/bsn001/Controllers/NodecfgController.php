<?php
declare(strict_types=1);

namespace App\Modules\Bsn001\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Bsn001\Svc;

/** Cau hinh theo don vi: san pham cua don vi nay co can phe duyet khong (ke thua tu don vi cha neu khong dat rieng). */
class NodecfgController extends BaseController
{
    protected string $permFunc = 'nodecfg';
    protected array $actionPerm = ['save' => 'edit'];

    public function indexAction()
    {
        [$sw, $sb] = di('acl')->scopeSql('bsn001.nodecfg.view', 'n.id');
        $rows = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level, s.require_approval FROM sys_org_nodes n LEFT JOIN bsn001node_settings s ON s.node_id = n.id
                             WHERE n.deleted_at IS NULL AND n.status = 'active' AND $sw ORDER BY n.path", $sb) as $n) {
            [$need, $src] = Svc::requireApproval((int) $n['id']);
            $n['effective'] = $need;
            $n['source'] = $src;
            $n['mode'] = Svc::modeFor((int) $n['id']);
            $rows[] = $n;
        }
        $this->render('bsn001/nodecfg/index', ['title' => t('menu.bsn_nodecfg'), 'rows' => $rows, 'canEdit' => can('bsn001.nodecfg.edit'),
            'def' => Svc::setting('default_require_approval', '1') === '1', 'useWf' => Svc::setting('use_workflow', '1') === '1']);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('bsn001/nodecfg');
        }
        Logger::operation('update', 'bsn001 nodecfg');
        Repo::tx(function () {
            if (di('acl')->isSuper() || can('bsn001.nodecfg.edit')) {
                if ($this->request->getPost('default_require_approval') !== null) {
                    Svc::setSetting('default_require_approval', $this->request->getPost('default_require_approval', 'int', 1) ? '1' : '0');
                    Svc::setSetting('use_workflow', $this->request->getPost('use_workflow', 'int', 0) ? '1' : '0');
                }
            }
            foreach ((array) $this->request->getPost('cfg', null, []) as $nodeId => $val) {
                $nodeId = (int) $nodeId;
                if (!$nodeId || !di('acl')->canNode('bsn001.nodecfg.edit', $nodeId) || !in_array($val, ['inherit', '1', '0'], true)) {
                    continue;
                }
                if ($val === 'inherit') {
                    Repo::exec('DELETE FROM bsn001node_settings WHERE node_id = ?', [$nodeId]);
                } else {
                    Repo::exec('INSERT INTO bsn001node_settings (node_id, require_approval, updated_at, updated_by) VALUES (?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE require_approval = VALUES(require_approval), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)',
                        [$nodeId, (int) $val, Repo::now(), Repo::uid()]);
                }
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('bsn001/nodecfg');
    }
}
