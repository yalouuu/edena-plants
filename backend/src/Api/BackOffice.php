<?php

declare(strict_types=1);

namespace App\Api;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;

/**
 * Recognises the operations reserved to administrators: their address starts with /admin.
 */
final class BackOffice
{
    public static function contains(?Operation $operation): bool
    {
        return $operation instanceof HttpOperation && str_starts_with((string) $operation->getUriTemplate(), '/admin/');
    }
}
