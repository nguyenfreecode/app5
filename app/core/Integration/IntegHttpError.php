<?php
declare(strict_types=1);

namespace App\Core\Integration;

final class IntegHttpError extends \RuntimeException
{
    public function __construct(public readonly int $http, string $msg)
    {
        parent::__construct($msg);
    }
}
