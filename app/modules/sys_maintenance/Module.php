<?php
declare(strict_types=1);

namespace App\Modules\Sys_maintenance;

use App\Core\ModuleBase;

final class Module extends ModuleBase
{
    protected function controllersNamespace(): string
    {
        return 'App\\Modules\\Sys_maintenance\\Controllers';
    }
}
