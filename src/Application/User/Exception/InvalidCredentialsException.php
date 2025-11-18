<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class InvalidCredentialsException extends DomainException
{
    public static function create(): self
    {
        return new self('Invalid email or password.');
    }
}

