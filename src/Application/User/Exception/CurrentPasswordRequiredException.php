<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class CurrentPasswordRequiredException extends DomainException
{
    public static function create(): self
    {
        return new self('Current password is required to set a new password.');
    }
}

