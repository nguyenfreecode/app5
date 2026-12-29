<?php
declare(strict_types=1);

namespace App\Modules\Sys_user\Controllers;

use App\Core\BaseController;
use App\Core\Repo;

class HomeController extends BaseController
{
    public function indexAction()
    {
        $acl = di('acl');
        $stats = [];
        if ($acl->can('sys_user.users.view')) {
            $stats[] = ['icon' => 'bi-people', 'color' => 'primary', 'label' => 'menu.users', 'value' => Repo::val('SELECT COUNT(*) FROM sys_user_users WHERE deleted_at IS NULL'), 'url' => 'sys_user/users'];
        }
        if ($acl->can('sys_org.nodes.view')) {
            $stats[] = ['icon' => 'bi-diagram-3', 'color' => 'success', 'label' => 'menu.nodes', 'value' => Repo::val('SELECT COUNT(*) FROM sys_org_nodes WHERE deleted_at IS NULL'), 'url' => 'sys_org/nodes'];
        }
        if ($acl->can('sys_user.sessions.view')) {
            $stats[] = ['icon' => 'bi-hdd-network', 'color' => 'warning', 'label' => 'menu.sessions', 'value' => Repo::val('SELECT COUNT(*) FROM sys_user_sessions WHERE revoked_at IS NULL AND expires_at > ?', [Repo::now()]), 'url' => 'sys_user/sessions'];
        }
        $uid = (int) di('auth')->id();
        if ($acl->can('sys_workflow.tasks.view')) {
            $stats[] = ['icon' => 'bi-list-task', 'color' => 'danger', 'label' => 'menu.tasks', 'value' => count(\App\Core\Workflow::myTasks($uid)), 'url' => 'sys_workflow/tasks'];
        }
        if ($acl->can('sys_approval.requests.view')) {
            $stats[] = ['icon' => 'bi-check2-square', 'color' => 'secondary', 'label' => 'ap.tab.inbox', 'value' => count(\App\Core\Approval::inbox($uid)), 'url' => 'sys_approval/requests'];
        }
        $recent = [];
        if ($acl->can('sys_log.operations.view')) {
            $recent = Repo::all('SELECT * FROM sys_log_operation_logs ORDER BY id DESC LIMIT 8');
            $stats[] = ['icon' => 'bi-activity', 'color' => 'info', 'label' => 'menu.operations', 'value' => Repo::val('SELECT COUNT(*) FROM sys_log_operation_logs WHERE created_at >= ?', [date('Y-m-d 00:00:00')]), 'url' => 'sys_log/operations'];
        }
        $this->render('sys_user/home/index', ['title' => t('menu.dashboard'), 'stats' => $stats, 'recent' => $recent, 'user' => di('auth')->user()]);
    }
}
