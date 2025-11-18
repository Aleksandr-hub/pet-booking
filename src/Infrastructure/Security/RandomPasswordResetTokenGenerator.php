<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\User\PasswordResetTokenGeneratorInterface;

final class RandomPasswordResetTokenGenerator implements PasswordResetTokenGeneratorInterface
{
    private const TOKEN_LENGTH = 64;

    public function generate(): string
    {
        return bin2hex(random_bytes(self::TOKEN_LENGTH / 2));
    }
}

