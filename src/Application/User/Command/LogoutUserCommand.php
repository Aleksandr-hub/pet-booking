<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class LogoutUserCommand
{
    public function __construct(
        #[Assert\NotBlank(message: 'form.error.refresh_token.not_blank')]
        public string $refreshToken,

        #[Assert\NotBlank(message: 'form.error.user_id.not_blank')]
        public string $userId
    ) {
    }
}

