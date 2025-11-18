<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class PasswordUnchangedException extends DomainException
{
    public static function create(): self
    {
        return new self('New password must be different from current password.');
    }
}

