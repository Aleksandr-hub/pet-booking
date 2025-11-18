<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Security\TokenManagerInterface;
use App\Application\Security\TokenPair;
use App\Domain\Entity\User;
use DateTimeImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtTokenManager implements TokenManagerInterface
{
    private const ALGORITHM = 'HS256';
    private const ACCESS_TOKEN_TYPE = 'access';
    private const REFRESH_TOKEN_TYPE = 'refresh';

    public function __construct(
        private string $secret,
        private int $accessTokenTtl,
        private int $refreshTokenTtl
    ) {
    }

    public function createForUser(User $user): TokenPair
    {
        $issuedAt = new DateTimeImmutable();
        $accessExpiresAt = $issuedAt->modify(sprintf('+%d seconds', $this->accessTokenTtl));
        $refreshExpiresAt = $issuedAt->modify(sprintf('+%d seconds', $this->refreshTokenTtl));

        $accessToken = $this->encodeToken([
            'sub' => (string) $user->getId(),
            'email' => (string) $user->getEmail(),
            'iat' => $issuedAt->getTimestamp(),
            'nbf' => $issuedAt->getTimestamp(),
            'exp' => $accessExpiresAt->getTimestamp(),
            'type' => self::ACCESS_TOKEN_TYPE,
            'jti' => $this->generateTokenId(),
        ]);

        $refreshToken = $this->encodeToken([
            'sub' => (string) $user->getId(),
            'email' => (string) $user->getEmail(),
            'iat' => $issuedAt->getTimestamp(),
            'nbf' => $issuedAt->getTimestamp(),
            'exp' => $refreshExpiresAt->getTimestamp(),
            'type' => self::REFRESH_TOKEN_TYPE,
            'jti' => $this->generateTokenId(),
        ]);

        return new TokenPair(
            $accessToken,
            $accessExpiresAt,
            $refreshToken,
            $refreshExpiresAt
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function encodeToken(array $payload): string
    {
        return JWT::encode($payload, $this->secret, self::ALGORITHM);
    }

    public function decode(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->secret, self::ALGORITHM));

        return (array) $decoded;
    }

    private function generateTokenId(): string
    {
        return bin2hex(random_bytes(16));
    }
}

