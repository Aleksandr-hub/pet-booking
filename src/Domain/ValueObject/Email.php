<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Email Value Object
 * 
 * Value Object - це об'єкт, який представляє значення, а не сутність.
 * 
 * Ключові характеристики Value Objects:
 * 1. Immutable (незмінний) - після створення не можна змінити
 * 2. Порівнюється за значенням, не за identity
 * 3. Містить бізнес-логіку та валідацію
 * 4. Не має власного ID
 * 
 * Чому Email - це Value Object, а не string?
 * - ✅ Типізація: Email $email замість string $email
 * - ✅ Валідація: перевірка формату в одному місці
 * - ✅ Бізнес-логіка: нормалізація (lowercase), доменна перевірка
 * - ✅ Безпека: неможливо передати невалідний email
 */
final readonly class Email
{
    private function __construct(
        private string $value
    ) {
        $this->validate($value);
    }

    /**
     * Factory method - створює Email з string
     * 
     * Чому factory method, а не конструктор?
     * - Можна додати додаткову логіку (нормалізація)
     * - Можна використовувати named constructor (fromString, fromUserInput)
     * - Більш явний намір коду
     */
    public static function fromString(string $email): self
    {
        // Нормалізуємо email (lowercase, trim)
        $normalized = strtolower(trim($email));
        
        return new self($normalized);
    }

    /**
     * Валідація email
     * 
     * Чому валідація тут, а не в Form class?
     * - Domain валідація - це бізнес-правила (email має бути валідним ЗАВЖДИ)
     * - Form валідація - це валідація вводу користувача (може бути різною)
     * - Domain не залежить від Presentation (Form classes)
     */
    private function validate(string $email): void
    {
        if (empty($email)) {
            throw new InvalidArgumentException('Email cannot be empty');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email format: {$email}");
        }

        // Додаткова перевірка довжини (бізнес-правило)
        if (strlen($email) > 255) {
            throw new InvalidArgumentException('Email is too long (max 255 characters)');
        }
    }

    /**
     * Отримати значення email
     * 
     * Чому метод value(), а не public property?
     * - Контроль доступу (можна додати логіку)
     * - Можна змінити реалізацію без breaking changes
     * - Явний намір: "я хочу отримати значення"
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Порівняння за значенням
     * 
     * Value Objects порівнюються за значенням, не за identity.
     * Два Email з однаковим значенням = один і той самий Email.
     */
    public function equals(Email $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * String representation
     * 
     * Дозволяє використовувати Email як string в деяких контекстах
     * (наприклад, в SQL запитах, логах)
     */
    public function __toString(): string
    {
        return $this->value;
    }
}

