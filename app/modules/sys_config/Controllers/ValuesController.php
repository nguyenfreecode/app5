<?php
declare(strict_types=1);

namespace App\Modules\Sys_config\Controllers;

use App\Core\BaseController;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_config\Svc;

/** Gia tri cau hinh theo he thong / cong ty / chi nhanh / nguoi dung. */
class ValuesController extends BaseController
{
    protected string $permFunc = 'values';
    protected array $actionPerm = ['save' => 'edit'];

    public function indexAction()
    {
        $type = (string) $this->request->getQuery('scope', 'string', '');
        $id = (int) $this->request->getQuery('id', 'int', 0);
        if (!in_array($type, Svc::SCOPES, true)) {
            // quan tri toan he thong mo cap he thong; quan tri don vi mo don vi cua minh
            $type = 'system';
            if (di('acl')->scope('sys_config.values.view') !== null && ($first = $this->nodes('company')[0] ?? $this->nodes('branch')[0] ?? null)) {
                $type = $first['node_type'];
                $id = (int) $first['id'];
            }
        }
        $targets = $type === 'system' ? [] : ($type === 'user' ? $this->users() : $this->nodes($type));
        if ($type !== 'system' && !$id && $targets) {
            $id = (int) $targets[0]['id'];
        }
        $scope = Svc::scope($type, $id);
        if ($scope && !Svc::allowed($scope, 'sys_config.values.view')) {
            return $this->dispatcher->forward(['action' => 'forbidden']);
        }

        $rows = [];
        if ($scope) {
            $chain = Svc::chain($scope);
            $values = Config::valuesFor((int) $scope['user']);
            $canWrite = Svc::allowed($scope, 'sys_config.values.edit');
            foreach (Config::params() as $p) {
                if (!(int) $p['allow_' . $type] || !Svc::bridgeAllowed($p, 'view')) {
                    continue;
                }
                [$own, $locked] = Svc::current($p, $scope);
                [$eff, $src] = (int) $p['is_bridge'] ? [$own, 's'] : Config::resolve($p, $chain, $values);
                $lockedAbove = Svc::lockedAbove($p, $scope);
                $rows[$p['module']][] = ['p' => $p, 'label' => Svc::label($p), 'own' => $own, 'locked' => $locked,
                    'eff' => $eff ?? (string) $p['default_value'], 'src' => $src, 'lockedAbove' => $lockedAbove,
                    'options' => $p['data_type'] === 'select' ? Svc::options($p) : [],
                    'editable' => $canWrite && !$lockedAbove && Svc::bridgeAllowed($p, 'edit')];
            }
        }
        $tab = (string) $this->request->getQuery('tab', 'string', '');
        if (!isset($rows[$tab])) {
            $tab = (string) (array_key_first($rows) ?? '');
        }
        $this->render('sys_config/values/index', ['title' => t('menu.sys_config_values'), 'type' => $type, 'id' => $id,
            'targets' => $targets, 'rows' => $rows, 'tab' => $tab, 'sources' => $this->sourceNames($scope)]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_config/values');
        }
        $type = (string) $this->post('scope');
        $id = (int) $this->post('id');
        $tab = (string) $this->post('tab');
        $back = 'sys_config/values?' . http_build_query(['scope' => $type, 'id' => $id, 'tab' => $tab]);
        $scope = Svc::scope($type, $id);
        if (!$scope || !Svc::allowed($scope, 'sys_config.values.edit')) {
            return $this->dispatcher->forward(['action' => 'forbidden']);
        }
        $shown = (array) $this->request->getPost('p');
        $override = (array) $this->request->getPost('o');
        $input = (array) $this->request->getPost('v');
        $lock = (array) $this->request->getPost('l');

        $plan = $errors = [];
        foreach (Config::params() as $p) {
            $pid = (int) $p['id'];
            if (!isset($shown[$pid]) || !(int) $p['allow_' . $type] || !Svc::bridgeAllowed($p, 'edit') || Svc::lockedAbove($p, $scope)) {
                continue;
            }
            $bridge = (bool) (int) $p['is_bridge'];
            [$own, $ownLocked] = Svc::current($p, $scope);
            $value = null;
            $locked = 0;
            if ($bridge || isset($override[$pid])) {
                $raw = is_string($input[$pid] ?? null) ? $input[$pid] : '';
                $locked = !$bridge && $type !== 'user' && isset($lock[$pid]) ? 1 : 0;
                // gia tri khong doi thi khong kiem tra lai (du lieu cu co the nam ngoai gioi han)
                if ($raw === (string) $own && $own !== null) {
                    $value = $own;
                } else {
                    try {
                        $value = Svc::validate($p, $raw);
                    } catch (\InvalidArgumentException $e) {
                        $errors[] = $e->getMessage();
                        continue;
                    }
                }
            }
            if ($value !== $own || $locked !== $ownLocked) {
                $plan[] = [$p, $value, $locked];
            }
        }
        if ($errors) {
            $this->flash('danger', t('msg.invalid_value') . ': ' . implode(', ', $errors));
            return $this->redirect($back);
        }
        if ($plan) {
            Logger::operation('update', 'sys_config values ' . $scope['key']);
            $batch = Svc::newBatch();
            $reason = (string) $this->post('reason', '');
            Repo::tx(function () use ($plan, $scope, $batch, $reason) {
                foreach ($plan as [$p, $value, $locked]) {
                    Svc::write($p, $scope, $value, $locked, $batch, 'save', $reason);
                }
            });
            Svc::afterCommit();
        }
        $this->flash('success', t('msg.saved'));
        return $this->redirect($back);
    }

    private function nodes(string $type): array
    {
        [$w, $b] = di('acl')->scopeSql('sys_config.values.view', 'id');
        return Repo::all("SELECT id, node_type, code, name FROM sys_org_nodes WHERE deleted_at IS NULL AND node_type = ? AND $w ORDER BY path", array_merge([$type], $b));
    }

    private function users(): array
    {
        $nodes = di('acl')->scope('sys_config.values.view');
        $where = 'u.deleted_at IS NULL';
        $bind = [];
        if ($nodes !== null) {
            [$ph, $bind] = Repo::in($nodes);
            $where .= " AND EXISTS (SELECT 1 FROM sys_user_nodes un WHERE un.user_id = u.id AND un.node_id IN ($ph))";
        }
        return Repo::all("SELECT u.id, u.username AS code, u.full_name AS name FROM sys_user_users u WHERE $where ORDER BY u.username LIMIT 1000", $bind);
    }

    /** scope_key => ten hien thi cua nguon gia tri. */
    private function sourceNames(?array $scope): array
    {
        $out = ['s' => t('sys_config.scope.system')];
        foreach ($scope ? Svc::chain($scope) : [] as [$type, $key]) {
            if ($type === 'company' || $type === 'branch') {
                $out[$key] = t('sys_config.scope.' . $type) . ': ' . Repo::val('SELECT name FROM sys_org_nodes WHERE id = ?', [(int) substr($key, 1)]);
            } elseif ($type === 'user') {
                $out[$key] = t('sys_config.scope.user');
            }
        }
        return $out;
    }
}
