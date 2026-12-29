<?php
declare(strict_types=1);

namespace App\Modules\Com_template;

use App\Core\ModuleBase;

final class Module extends ModuleBase
{
    protected function controllersNamespace(): string
    {
        return 'App\\Modules\\Com_template\\Controllers';
    }
}
