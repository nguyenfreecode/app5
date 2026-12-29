<?php
declare(strict_types=1);

namespace App\Modules\Sys_workflow;

use App\Core\ModuleBase;

final class Module extends ModuleBase
{
    protected function controllersNamespace(): string
    {
        return 'App\\Modules\\Sys_workflow\\Controllers';
    }
}
