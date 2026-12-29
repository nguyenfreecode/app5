<?php
declare(strict_types=1);

namespace App\Modules\Sys_config\Controllers;

use App\Core\BaseController;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Repo;
use App\Modules\Sys_config\Svc;

/** Thiet lap ca nhan: chi can dang nhap, chi sua gia tri cua chinh minh, chi tham so cho phep tu sua. */
class MyController extends BaseController
{
    public function indexAction()
    {
        $scope = Svc::scope('user', (int) di('auth')->id());
        $chain = Svc::chain($scope);
        $values = Config::valuesFor($scope['user']);
        $rows = [];
        foreach ($this->params() as $p) {
            [$own] = Svc::current($p, $scope);
            [$eff] = Config::resolve($p, $chain, $values);
            $rows[] = ['p' => $p, 'label' => Svc::label($p), 'own' => $own, 'eff' => $eff ?? (string) $p['default_value'],
                'options' => $p['data_type'] === 'select' ? Svc::options($p) : [], 'locked' => Svc::lockedAbove($p, $scope)];
        }
        $this->render('sys_config/my/index', ['title' => t('menu.sys_config_my'), 'rows' => $rows]);
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('sys_config/my');
        }
        $scope = Svc::scope('user', (int) di('auth')->id());
        $override = (array) $this->request->getPost('o');
        $input = (array) $this->request->getPost('v');
        $plan = $errors = [];
        foreach ($this->params() as $p) {
            $pid = (int) $p['id'];
            if (Svc::lockedAbove($p, $scope)) {
                continue;
            }
            $value = null;
            if (isset($override[$pid])) {
                try {
                    $value = Svc::validate($p, is_string($input[$pid] ?? null) ? $input[$pid] : '');
                } catch (\InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                    continue;
                }
            }
            $plan[] = [$p, $value];
        }
        if ($errors) {
            $this->flash('danger', t('msg.invalid_value') . ': ' . implode(', ', $errors));
            return $this->redirect('sys_config/my');
        }
        Logger::operation('update', 'sys_config my settings');
        $batch = Svc::newBatch();
        Repo::tx(function () use ($plan, $scope, $batch) {
            foreach ($plan as [$p, $value]) {
                Svc::write($p, $scope, $value, 0, $batch, 'self');
            }
        });
        Svc::afterCommit();
        $this->flash('success', t('msg.saved'));
        return $this->redirect('sys_config/my');
    }

    private function params(): array
    {
        return array_filter(Config::params(), fn($p) => (int) $p['allow_user'] && (int) $p['user_editable'] && !(int) $p['is_bridge']);
    }
}
