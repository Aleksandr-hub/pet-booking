<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Entity;

use App\Domain\Entity\User as DomainUser;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Doctrine User Entity
 * 
 * Це Infrastructure Entity, яка мапиться на Domain Entity.
 * 
 * Чому окрема Entity для Infrastructure?
 * - ✅ Domain Entity не має Doctrine анотацій (Clean Architecture)
 * - ✅ Infrastructure Entity містить mapping логіку
 * - ✅ Можна змінити mapping без зміни Domain
 * 
 * Як працює:
 * 1. Doctrine працює з Infrastructure\Entity\User
 * 2. Infrastructure\Entity\User конвертується в Domain\Entity\User
 * 3. Repository працює з Domain\Entity\User
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
class User
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $passwordHash;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $firstName;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $lastName;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $updatedAt = null;

    /**
     * Конвертувати Infrastructure Entity в Domain Entity
     */
    public function toDomain(): DomainUser
    {
        return DomainUser::restore(
            UserId::fromString($this->id),
            Email::fromString($this->email),
            PasswordHash::fromHash($this->passwordHash),
            $this->firstName,
            $this->lastName,
            $this->createdAt,
            $this->updatedAt
        );
    }

    /**
     * Створити Infrastructure Entity з Domain Entity
     */
    public static function fromDomain(DomainUser $domainUser): self
    {
        $entity = new self();
        $entity->id = $domainUser->getId()->value();
        $entity->email = $domainUser->getEmail()->value();
        $entity->passwordHash = $domainUser->getPasswordHash()->value();
        $entity->firstName = $domainUser->getFirstName();
        $entity->lastName = $domainUser->getLastName();
        $entity->createdAt = $domainUser->getCreatedAt();
        $entity->updatedAt = $domainUser->getUpdatedAt();

        return $entity;
    }

    // Getters для Doctrine

    public function getId(): string
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // Setters для Doctrine (тільки для оновлення)

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setPasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function setUpdatedAt(?DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}

