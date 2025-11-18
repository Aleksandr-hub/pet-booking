<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class InvalidRefreshTokenException extends DomainException
{
    public static function because(string $reason): self
    {
        return new self(sprintf('Invalid refresh token: %s', $reason));
    }
}

