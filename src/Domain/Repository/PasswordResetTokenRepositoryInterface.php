<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\PasswordResetToken;
use App\Domain\ValueObject\UserId;

interface PasswordResetTokenRepositoryInterface
{
    public function save(PasswordResetToken $token): void;

    public function findByHash(string $tokenHash): ?PasswordResetToken;

    public function delete(PasswordResetToken $token): void;

    public function deleteAllForUser(UserId $userId): void;
}

