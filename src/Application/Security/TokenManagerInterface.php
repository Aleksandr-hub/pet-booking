<?php

declare(strict_types=1);

namespace App\Application\Security;

use App\Domain\Entity\User;

interface TokenManagerInterface
{
    public function createForUser(User $user): TokenPair;

    /**
     * @return array<string, mixed>
     */
    public function decode(string $token): array;
}

