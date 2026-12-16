<?php
declare(strict_types=1);

namespace App\Modules\Sys003\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

class HomeController extends BaseController
{
    public function indexAction()
    {
        $acl = di('acl');
        $stats = [];
        if ($acl->can('sys003.users.view')) {
            $stats[] = ['icon' => 'bi-people', 'color' => 'primary', 'label' => 'menu.users', 'value' => Repo::val('SELECT COUNT(*) FROM sys003users WHERE deleted_at IS NULL'), 'url' => 'sys003/users'];
        }
        if ($acl->can('sys002.nodes.view')) {
            $stats[] = ['icon' => 'bi-diagram-3', 'color' => 'success', 'label' => 'menu.nodes', 'value' => Repo::val('SELECT COUNT(*) FROM sys002nodes WHERE deleted_at IS NULL'), 'url' => 'sys002/nodes'];
        }
        if ($acl->can('sys003.sessions.view')) {
            $stats[] = ['icon' => 'bi-hdd-network', 'color' => 'warning', 'label' => 'menu.sessions', 'value' => Repo::val('SELECT COUNT(*) FROM sys003sessions WHERE revoked_at IS NULL AND expires_at > ?', [Repo::now()]), 'url' => 'sys003/sessions'];
        }
        $uid = (int) di('auth')->id();
        if ($acl->can('sys006.tasks.view')) {
            $stats[] = ['icon' => 'bi-list-task', 'color' => 'danger', 'label' => 'menu.tasks', 'value' => count(\App\Core\Workflow::myTasks($uid)), 'url' => 'sys006/tasks'];
        }
        if ($acl->can('sys007.requests.view')) {
            $stats[] = ['icon' => 'bi-check2-square', 'color' => 'secondary', 'label' => 'ap.tab.inbox', 'value' => count(\App\Core\Approval::inbox($uid)), 'url' => 'sys007/requests'];
        }
        $recent = [];
        if ($acl->can('sys005.operations.view')) {
            $recent = Repo::all('SELECT * FROM sys005operation_logs ORDER BY id DESC LIMIT 8');
            $stats[] = ['icon' => 'bi-activity', 'color' => 'info', 'label' => 'menu.operations', 'value' => Repo::val('SELECT COUNT(*) FROM sys005operation_logs WHERE created_at >= ?', [date('Y-m-d 00:00:00')]), 'url' => 'sys005/operations'];
        }
        $this->render('sys003/home/index', ['title' => t('menu.dashboard'), 'stats' => $stats, 'recent' => $recent, 'user' => di('auth')->user()]);
    }
}
