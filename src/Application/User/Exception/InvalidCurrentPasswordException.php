<?php

declare(strict_types=1);

namespace App\Application\User\Exception;

use DomainException;

final class InvalidCurrentPasswordException extends DomainException
{
    public static function create(): self
    {
        return new self('Current password is incorrect.');
    }
}

