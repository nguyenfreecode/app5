<?php
declare(strict_types=1);

namespace App\Core\Api;

final class ApiError extends \RuntimeException
{
    public function __construct(public int $status, public string $errCode, public ?int $keyId = null, public int $retryAfter = 0)
    {
        parent::__construct($errCode);
    }
}
