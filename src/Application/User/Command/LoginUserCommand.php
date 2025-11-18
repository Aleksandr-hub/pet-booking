<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class LoginUserCommand
{
    public function __construct(
        #[Assert\NotBlank(message: 'form.error.email.not_blank')]
        #[Assert\Email(message: 'form.error.email.invalid')]
        public string $email,

        #[Assert\NotBlank(message: 'form.error.password.not_blank')]
        public string $password
    ) {
    }
}

