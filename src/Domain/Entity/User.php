<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;

/**
 * User Entity - Domain Model
 * 
 * Entity vs Value Object:
 * - Entity має identity (UserId) - два User з однаковими даними = різні об'єкти
 * - Value Object не має identity - два Email з однаковим значенням = один об'єкт
 * 
 * Чому User - це Entity?
 * - Має унікальний ID (UserId)
 * - Може змінюватися в часі (email, password)
 * - Потрібна для зберігання в БД
 * 
 * Clean Architecture принципи:
 * 1. Domain не залежить від Infrastructure (немає Doctrine анотацій тут!)
 * 2. Domain містить бізнес-логіку
 * 3. Domain не знає про HTTP, БД, фреймворки
 */
class User
{
    private DateTimeImmutable $createdAt;
    private ?DateTimeImmutable $updatedAt = null;

    /**
     * Приватний конструктор + static factory method
     * 
     * Чому не публічний конструктор?
     * - Контроль створення (можна додати валідацію)
     * - Можна мати кілька factory methods (create, register, restore)
     * - Можна використовувати Builder pattern
     */
    private function __construct(
        private UserId $id,
        private Email $email,
        private PasswordHash $passwordHash,
        private string $firstName,
        private string $lastName,
        DateTimeImmutable $createdAt
    ) {
        $this->createdAt = $createdAt;
        $this->validate();
    }

    /**
     * Factory method - створення нового користувача
     * 
     * Використовується при реєстрації нового користувача.
     * Генерує новий UserId та встановлює createdAt.
     */
    public static function create(
        Email $email,
        PasswordHash $passwordHash,
        string $firstName,
        string $lastName
    ): self {
        return new self(
            UserId::generate(),
            $email,
            $passwordHash,
            $firstName,
            $lastName,
            new DateTimeImmutable()
        );
    }

    /**
     * Factory method - відновлення з БД
     * 
     * Використовується Repository для відновлення User з БД.
     * Приймає існуючий UserId та дати.
     */
    public static function restore(
        UserId $id,
        Email $email,
        PasswordHash $passwordHash,
        string $firstName,
        string $lastName,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $updatedAt = null
    ): self {
        $user = new self(
            $id,
            $email,
            $passwordHash,
            $firstName,
            $lastName,
            $createdAt
        );
        
        $user->updatedAt = $updatedAt;
        
        return $user;
    }

    /**
     * Валідація бізнес-правил
     * 
     * Чому валідація тут, а не в Form class?
     * - Domain валідація = бізнес-правила (завжди мають виконуватися)
     * - Form валідація = валідація вводу (може бути різною)
     * - Domain не залежить від Presentation
     */
    private function validate(): void
    {
        if (empty($this->firstName)) {
            throw new \DomainException('First name cannot be empty');
        }

        if (empty($this->lastName)) {
            throw new \DomainException('Last name cannot be empty');
        }

        if (strlen($this->firstName) > 100) {
            throw new \DomainException('First name is too long (max 100 characters)');
        }

        if (strlen($this->lastName) > 100) {
            throw new \DomainException('Last name is too long (max 100 characters)');
        }
    }

    // Getters

    public function getId(): UserId
    {
        return $this->id;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getPasswordHash(): PasswordHash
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

    public function getFullName(): string
    {
        return "{$this->firstName} {$this->lastName}";
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // Business Logic Methods

    /**
     * Змінити email
     * 
     * Бізнес-правило: email не може бути таким самим
     */
    public function changeEmail(Email $newEmail): void
    {
        if ($this->email->equals($newEmail)) {
            throw new \DomainException('New email must be different from current email');
        }

        $this->email = $newEmail;
        $this->markAsUpdated();
    }

    /**
     * Змінити пароль
     * 
     * Бізнес-правило: новий пароль не може бути таким самим
     */
    public function changePassword(PasswordHash $newPasswordHash): void
    {
        if ($this->passwordHash->equals($newPasswordHash)) {
            throw new \DomainException('New password must be different from current password');
        }

        $this->passwordHash = $newPasswordHash;
        $this->markAsUpdated();
    }

    /**
     * Оновити ім'я
     */
    public function updateName(string $firstName, string $lastName): void
    {
        $oldFirstName = $this->firstName;
        $oldLastName = $this->lastName;

        $this->firstName = $firstName;
        $this->lastName = $lastName;

        try {
            $this->validate();
        } catch (\DomainException $e) {
            // Rollback при помилці валідації
            $this->firstName = $oldFirstName;
            $this->lastName = $oldLastName;
            throw $e;
        }

        $this->markAsUpdated();
    }

    /**
     * Позначити як оновлений
     * 
     * Використовується для оновлення updatedAt timestamp.
     * Repository може використовувати це для автоматичного оновлення.
     */
    private function markAsUpdated(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}

