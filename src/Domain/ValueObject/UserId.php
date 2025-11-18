<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

/**
 * UserId Value Object
 * 
 * Чому UserId - це Value Object, а не int або string?
 * - ✅ Типізація: UserId $id замість int|string $id
 * - ✅ Валідація: перевірка формату UUID
 * - ✅ Безпека: неможливо передати невалідний ID
 * - ✅ Явність: UserId ясно показує, що це ID користувача
 * 
 * Альтернативи:
 * - int $id - простіше, але менш типобезпечно
 * - string $id - гнучкіше, але менш безпечно
 * - UUID - стандартний формат, підтримує distributed systems
 */
final readonly class UserId
{
    private function __construct(
        private UuidInterface $value
    ) {
    }

    /**
     * Створити новий UserId (генерує UUID)
     */
    public static function generate(): self
    {
        return new self(Uuid::uuid7());
    }

    /**
     * Створити UserId з існуючого UUID string
     */
    public static function fromString(string $uuid): self
    {
        if (!Uuid::isValid($uuid)) {
            throw new InvalidArgumentException("Invalid UUID format: {$uuid}");
        }

        return new self(Uuid::fromString($uuid));
    }

    /**
     * Створити UserId з UuidInterface
     */
    public static function fromUuid(UuidInterface $uuid): self
    {
        return new self($uuid);
    }

    /**
     * Отримати UUID як string
     */
    public function value(): string
    {
        return $this->value->toString();
    }

    /**
     * Отримати UUID як UuidInterface
     */
    public function toUuid(): UuidInterface
    {
        return $this->value;
    }

    /**
     * Порівняння за значенням
     */
    public function equals(UserId $other): bool
    {
        return $this->value->equals($other->value);
    }

    /**
     * String representation
     */
    public function __toString(): string
    {
        return $this->value->toString();
    }
}

