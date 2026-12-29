<?php
declare(strict_types=1);

namespace App\Modules\Sys_workflow\Controllers;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Workflow;

/** Hop thu cong viec: cac buoc quy trinh dang cho toi xu ly. */
class TasksController extends BaseController
{
    protected string $permFunc = 'tasks';
    protected array $actionPerm = ['complete' => 'edit'];

    public function indexAction()
    {
        $this->render('sys_workflow/tasks/index', ['title' => t('menu.tasks'), 'tasks' => Workflow::myTasks((int) di('auth')->id()), 'canEdit' => can('sys_workflow.tasks.edit')]);
    }

    public function completeAction()
    {
        if ($this->request->isPost()) {
            try {
                Logger::operation('update', 'complete workflow task #' . (int) $this->request->getPost('id', 'int'));
                Workflow::completeTask((int) $this->request->getPost('id', 'int'), (string) $this->request->getPost('comment'), (int) di('auth')->id());
                $this->flash('success', t('wf.task_done'));
            } catch (\RuntimeException $e) {
                $this->flash('danger', $e->getMessage());
            }
        }
        return $this->redirect('sys_workflow/tasks');
    }
}
