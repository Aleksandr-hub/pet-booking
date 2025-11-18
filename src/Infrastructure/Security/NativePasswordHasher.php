<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Security\PasswordHasherInterface;

final class NativePasswordHasher implements PasswordHasherInterface
{
    public function hash(string $plainPassword): string
    {
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);

        if ($hash === false) {
            throw new \RuntimeException('Unable to hash password.');
        }

        return $hash;
    }

    public function verify(string $hashedPassword, string $plainPassword): bool
    {
        return password_verify($plainPassword, $hashedPassword);
    }
}


