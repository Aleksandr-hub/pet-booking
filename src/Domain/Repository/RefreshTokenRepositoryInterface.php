<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\RefreshToken;
use App\Domain\ValueObject\UserId;

interface RefreshTokenRepositoryInterface
{
    public function save(RefreshToken $refreshToken): void;

    public function findByTokenHash(string $tokenHash): ?RefreshToken;

    public function delete(RefreshToken $refreshToken): void;

    public function deleteAllForUser(UserId $userId): void;
}

