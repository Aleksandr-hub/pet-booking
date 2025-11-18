<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\User;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\UserId;

/**
 * UserRepository Interface
 * 
 * Repository Pattern - абстракція доступу до даних.
 * 
 * Чому Interface в Domain, а не в Infrastructure?
 * - ✅ Dependency Inversion Principle: Domain визначає контракт
 * - ✅ Domain не залежить від Infrastructure
 * - ✅ Можна мати кілька реалізацій (Doctrine, MongoDB, API)
 * - ✅ Легко тестувати (mock repository)
 * 
 * Чому не використати Doctrine Repository напряму?
 * - ❌ Domain залежав би від Infrastructure
 * - ❌ Неможливо змінити ORM без зміни Domain
 * - ❌ Складніше тестувати
 */
interface UserRepositoryInterface
{
    /**
     * Зберегти користувача
     * 
     * Може бути як insert, так і update - Repository вирішує.
     */
    public function save(User $user): void;

    /**
     * Знайти користувача за ID
     * 
     * Повертає null, якщо не знайдено.
     */
    public function findById(UserId $id): ?User;

    /**
     * Знайти користувача за email
     * 
     * Повертає null, якщо не знайдено.
     * Email унікальний, тому повертаємо один User або null.
     */
    public function findByEmail(Email $email): ?User;

    /**
     * Перевірити, чи існує користувач з email
     * 
     * Оптимізація: не завантажуємо весь User, тільки перевіряємо існування.
     */
    public function existsByEmail(Email $email): bool;

    /**
     * Видалити користувача
     */
    public function delete(User $user): void;

    /**
     * Отримати всіх користувачів
     * 
     * Увага: для великих даних використовуй пагінацію!
     * Це приклад для простоти.
     * 
     * @return User[]
     */
    public function findAll(): array;
}

