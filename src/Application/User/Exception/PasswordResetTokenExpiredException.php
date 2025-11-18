<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class PasswordResetTokenExpiredException extends DomainException
{
    public static function create(): self
    {
        return new self('Password reset token has expired.');
    }
}

