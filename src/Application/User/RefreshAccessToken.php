<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\Security\TokenPair;
use App\Application\User\Command\RefreshAccessTokenCommand;
use App\Application\User\Exception\InvalidRefreshTokenException;
use App\Domain\Entity\RefreshToken as DomainRefreshToken;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use Throwable;

final readonly class RefreshAccessToken
{
    public function __construct(
        private TokenManagerInterface $tokenManager,
        private RefreshTokenRepositoryInterface $refreshTokenRepository,
        private UserRepositoryInterface $userRepository
    ) {
    }

    public function __invoke(RefreshAccessTokenCommand $command): TokenPair
    {
        $payload = $this->decodeToken($command->refreshToken);

        if (($payload['type'] ?? null) !== 'refresh') {
            throw InvalidRefreshTokenException::because('token type must be refresh');
        }

        $tokenHash = $this->hashToken($command->refreshToken);
        $storedToken = $this->refreshTokenRepository->findByTokenHash($tokenHash);

        if ($storedToken === null) {
            throw InvalidRefreshTokenException::because('token not found or already rotated');
        }

        $now = new DateTimeImmutable();
        if ($storedToken->isExpired($now)) {
            $this->refreshTokenRepository->delete($storedToken);

            throw InvalidRefreshTokenException::because('token expired');
        }

        $subject = $payload['sub'] ?? null;

        if (!is_string($subject) || $subject === '') {
            $this->refreshTokenRepository->delete($storedToken);
            throw InvalidRefreshTokenException::because('missing subject claim');
        }

        try {
            $userId = UserId::fromString($subject);
        } catch (Throwable $exception) {
            $this->refreshTokenRepository->delete($storedToken);
            throw InvalidRefreshTokenException::because('invalid subject claim');
        }

        if (!$storedToken->getUserId()->equals($userId)) {
            $this->refreshTokenRepository->delete($storedToken);
            throw InvalidRefreshTokenException::because('token does not belong to subject');
        }

        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            $this->refreshTokenRepository->delete($storedToken);
            throw InvalidRefreshTokenException::because('user no longer exists');
        }

        // Remove all previous refresh tokens for this user (single active token policy).
        $this->refreshTokenRepository->deleteAllForUser($userId);

        $tokenPair = $this->tokenManager->createForUser($user);

        $this->refreshTokenRepository->save(
            DomainRefreshToken::create(
                $user->getId(),
                $this->hashToken($tokenPair->refreshToken),
                $tokenPair->refreshTokenExpiresAt
            )
        );

        return $tokenPair;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeToken(string $refreshToken): array
    {
        try {
            return $this->tokenManager->decode($refreshToken);
        } catch (Throwable $exception) {
            throw InvalidRefreshTokenException::because('cannot decode token');
        }
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

