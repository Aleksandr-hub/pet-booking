<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\ResetPasswordCommand;
use App\Application\User\Exception\PasswordResetTokenExpiredException;
use App\Application\User\Exception\PasswordResetTokenUsedException;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use DateInterval;
use DateTimeImmutable;
use Throwable;

final readonly class ResetPassword
{
    public function __construct(
        private PasswordResetTokenRepositoryInterface $passwordResetTokenRepository,
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private RefreshTokenRepositoryInterface $refreshTokenRepository
    ) {
    }

    public function __invoke(ResetPasswordCommand $command): void
    {
        $tokenHash = $this->hashToken($command->token);

        $passwordResetToken = $this->passwordResetTokenRepository->findByHash($tokenHash);

        if ($passwordResetToken === null) {
            throw PasswordResetTokenExpiredException::create();
        }

        if ($passwordResetToken->isUsed()) {
            $this->passwordResetTokenRepository->delete($passwordResetToken);

            throw PasswordResetTokenUsedException::create();
        }

        $now = new DateTimeImmutable();

        if ($passwordResetToken->isExpired($now)) {
            $this->passwordResetTokenRepository->delete($passwordResetToken);

            throw PasswordResetTokenExpiredException::create();
        }

        $user = $this->userRepository->findById($passwordResetToken->getUserId());

        if ($user === null) {
            $this->passwordResetTokenRepository->delete($passwordResetToken);

            throw PasswordResetTokenExpiredException::create();
        }

        $hashedPassword = $this->passwordHasher->hash($command->newPassword);

        $user->changePassword(\App\Domain\ValueObject\PasswordHash::fromHash($hashedPassword));

        $this->userRepository->save($user);

        $this->refreshTokenRepository->deleteAllForUser($user->getId());

        $passwordResetToken->markAsUsed($now);
        $this->passwordResetTokenRepository->save($passwordResetToken);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

