<?php
declare(strict_types=1);

namespace App\Modules\Com_importexport;

use App\Core\ModuleBase;

final class Module extends ModuleBase
{
    protected function controllersNamespace(): string
    {
        return 'App\\Modules\\Com_importexport\\Controllers';
    }
}
