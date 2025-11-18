<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ResetPasswordCommand
{
    public function __construct(
        #[Assert\NotBlank(message: 'form.error.token.not_blank')]
        public string $token,

        #[Assert\NotBlank(message: 'form.error.new_password.not_blank')]
        #[Assert\Length(min: 8, minMessage: 'form.error.new_password.length_min')]
        public string $newPassword
    ) {
    }
}

