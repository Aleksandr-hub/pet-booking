<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\User\Command\LogoutUserCommand;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\ValueObject\UserId;
use Throwable;

final readonly class LogoutUser
{
    public function __construct(
        private TokenManagerInterface $tokenManager,
        private RefreshTokenRepositoryInterface $refreshTokenRepository
    ) {
    }

    public function __invoke(LogoutUserCommand $command): void
    {
        try {
            $userId = UserId::fromString($command->userId);
        } catch (Throwable $exception) {
            return;
        }

        try {
            $payload = $this->tokenManager->decode($command->refreshToken);
        } catch (Throwable $exception) {
            return;
        }

        if (($payload['type'] ?? null) !== 'refresh') {
            return;
        }

        $hashedToken = $this->hashToken($command->refreshToken);
        $storedToken = $this->refreshTokenRepository->findByTokenHash($hashedToken);

        if ($storedToken === null) {
            return;
        }

        if (!$storedToken->getUserId()->equals($userId)) {
            return;
        }

        $this->refreshTokenRepository->delete($storedToken);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

