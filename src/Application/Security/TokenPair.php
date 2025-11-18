<?php

declare(strict_types=1);

namespace App\Application\Security;

use DateTimeImmutable;

final readonly class TokenPair
{
    public function __construct(
        public string $accessToken,
        public DateTimeImmutable $accessTokenExpiresAt,
        public string $refreshToken,
        public DateTimeImmutable $refreshTokenExpiresAt
    ) {
    }
}

