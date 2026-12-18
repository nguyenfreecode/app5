<?php
declare(strict_types=1);

namespace App\Modules\Sys010;

use App\Core\ModuleBase;

final class Module extends ModuleBase
{
    protected function controllersNamespace(): string
    {
        return 'App\\Modules\\Sys010\\Controllers';
    }
}
