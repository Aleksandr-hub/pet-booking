<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateUserProfileCommand
{
    public function __construct(
        #[Assert\NotBlank(message: 'form.error.first_name.not_blank')]
        #[Assert\Length(max: 100, maxMessage: 'form.error.first_name.max_length')]
        public string $firstName,

        #[Assert\NotBlank(message: 'form.error.last_name.not_blank')]
        #[Assert\Length(max: 100, maxMessage: 'form.error.last_name.max_length')]
        public string $lastName,

        public ?string $currentPassword = null,

        #[Assert\Length(min: 8, minMessage: 'form.error.new_password.length_min')]
        public ?string $newPassword = null
    ) {
    }
}

