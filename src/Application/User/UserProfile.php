<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Entity\User as DomainUser;
use DateTimeImmutable;

final readonly class UserProfile
{
    public function __construct(
        public string $id,
        public string $email,
        public string $firstName,
        public string $lastName,
        public string $fullName,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt
    ) {
    }

    public static function fromDomainUser(DomainUser $user): self
    {
        return new self(
            $user->getId()->value(),
            $user->getEmail()->value(),
            $user->getFirstName(),
            $user->getLastName(),
            $user->getFullName(),
            $user->getCreatedAt(),
            $user->getUpdatedAt()
        );
    }
}

