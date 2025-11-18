<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Entity\PasswordResetToken;
use App\Domain\Entity\User;

interface PasswordResetNotifierInterface
{
    public function send(User $user, PasswordResetToken $token, string $plainToken): void;
}

