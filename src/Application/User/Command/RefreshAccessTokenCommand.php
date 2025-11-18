<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RefreshAccessTokenCommand
{
    public function __construct(
        #[Assert\NotBlank(message: 'Refresh token cannot be empty.')]
        public string $refreshToken
    ) {
    }
}

