<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Di\DiInterface;
use Phalcon\Mvc\Dispatcher;
use Phalcon\Mvc\ModuleDefinitionInterface;

/** Lop co so cho Module.php cua moi module: chi can khai bao namespace controller. */
abstract class ModuleBase implements ModuleDefinitionInterface
{
    abstract protected function controllersNamespace(): string;

    public function registerAutoloaders(?DiInterface $container = null)
    {
        // namespace da dang ky o Bootstrap
    }

    public function registerServices(DiInterface $container)
    {
        $ns = $this->controllersNamespace();
        $container->set('dispatcher', function () use ($ns) {
            $d = new Dispatcher();
            $d->setDefaultNamespace($ns);
            return $d;
        });
    }
}
