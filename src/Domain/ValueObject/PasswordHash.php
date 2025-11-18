<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use InvalidArgumentException;

/**
 * PasswordHash Value Object
 * 
 * Чому окремий Value Object для PasswordHash?
 * - ✅ Безпека: не можна випадково передати plain password замість hash
 * - ✅ Типізація: PasswordHash $hash замість string $hash
 * - ✅ Валідація: перевірка формату hash (наприклад, bcrypt)
 * - ✅ Явність: ясно, що це hash, а не plain password
 * 
 * Важливо: НІКОЛИ не зберігай plain password в Domain!
 * Хешування відбувається в Application Layer (Use Case).
 */
final readonly class PasswordHash
{
    private function __construct(
        private string $value
    ) {
        $this->validate($value);
    }

    /**
     * Створити PasswordHash з готового hash
     * 
     * Використовується коли:
     * - Завантажуємо користувача з БД (hash вже є)
     * - Хешування відбулося в Application Layer
     */
    public static function fromHash(string $hash): self
    {
        return new self($hash);
    }

    /**
     * Валідація hash формату
     * 
     * Перевіряємо, що це дійсно hash (наприклад, bcrypt формат)
     */
    private function validate(string $hash): void
    {
        if (empty($hash)) {
            throw new InvalidArgumentException('Password hash cannot be empty');
        }

        // Bcrypt hash має формат: $2y$10$...
        // Можна додати перевірку формату
        if (strlen($hash) < 60) {
            throw new InvalidArgumentException('Invalid password hash format');
        }
    }

    /**
     * Отримати hash значення
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Порівняння hash (безпечне порівняння)
     * 
     * Використовуємо hash_equals для захисту від timing attacks
     */
    public function equals(PasswordHash $other): bool
    {
        return hash_equals($this->value, $other->value);
    }

    /**
     * String representation (обережно!)
     * 
     * НЕ використовуй __toString() для логування hash!
     * Hash може потрапити в логи, що небезпечно.
     */
    public function __toString(): string
    {
        return $this->value;
    }
}

