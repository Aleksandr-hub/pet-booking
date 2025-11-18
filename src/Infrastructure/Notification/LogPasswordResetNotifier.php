<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\User\PasswordResetNotifierInterface;
use App\Domain\Entity\PasswordResetToken;
use App\Domain\Entity\User;
use Psr\Log\LoggerInterface;

final class LogPasswordResetNotifier implements PasswordResetNotifierInterface
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    public function send(User $user, PasswordResetToken $token, string $plainToken): void
    {
        $this->logger->info('Password reset requested.', [
            'userId' => (string) $user->getId(),
            'email' => (string) $user->getEmail(),
            'token' => $plainToken,
            'expiresAt' => $token->getExpiresAt()->format(\DateTimeInterface::ATOM),
        ]);
    }
}

