<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\User as DomainUser;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\UserId;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Doctrine User Repository
 * 
 * Реалізація UserRepositoryInterface через Doctrine ORM.
 * 
 * Чому це в Infrastructure?
 * - ✅ Залежить від Doctrine (Infrastructure concern)
 * - ✅ Domain не знає про цю реалізацію
 * - ✅ Можна замінити на іншу реалізацію без зміни Domain
 * 
 * Як працює Dependency Inversion:
 * - Domain визначає Interface (UserRepositoryInterface)
 * - Infrastructure реалізує Interface (DoctrineUserRepository)
 * - Application використовує Interface (не знає про Doctrine)
 * 
 * Як працює конвертація:
 * - Doctrine працює з Infrastructure\Entity\User
 * - Repository конвертує в Domain\Entity\User
 * - Application працює тільки з Domain\Entity\User
 */
class DoctrineUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function save(DomainUser $user): void
    {
        // Перевіряємо, чи існує вже Infrastructure Entity
        $doctrineUser = $this->entityManager->find(DoctrineUser::class, $user->getId()->value());

        if ($doctrineUser === null) {
            // Новий User - створюємо Infrastructure Entity
            $doctrineUser = DoctrineUser::fromDomain($user);
            $this->entityManager->persist($doctrineUser);
        } else {
            // Існуючий User - оновлюємо Infrastructure Entity
            $doctrineUser = $this->updateFromDomain($doctrineUser, $user);
        }

        $this->entityManager->flush();
    }

    public function findById(UserId $id): ?DomainUser
    {
        $doctrineUser = $this->entityManager->find(DoctrineUser::class, $id->value());

        return $doctrineUser?->toDomain();
    }

    public function findByEmail(Email $email): ?DomainUser
    {
        $doctrineUser = $this->entityManager->getRepository(DoctrineUser::class)
            ->findOneBy(['email' => $email->value()]);

        return $doctrineUser?->toDomain();
    }

    public function existsByEmail(Email $email): bool
    {
        // Оптимізація: не завантажуємо весь User
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(u.id)')
            ->from(DoctrineUser::class, 'u')
            ->where('u.email = :email')
            ->setParameter('email', $email->value());

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function delete(DomainUser $user): void
    {
        $doctrineUser = $this->entityManager->find(DoctrineUser::class, $user->getId()->value());

        if ($doctrineUser !== null) {
            $this->entityManager->remove($doctrineUser);
            $this->entityManager->flush();
        }
    }

    /**
     * @return DomainUser[]
     */
    public function findAll(): array
    {
        $doctrineUsers = $this->entityManager->getRepository(DoctrineUser::class)->findAll();

        return array_map(
            fn(DoctrineUser $doctrineUser) => $doctrineUser->toDomain(),
            $doctrineUsers
        );
    }

    /**
     * Оновити Infrastructure Entity з Domain Entity
     */
    private function updateFromDomain(DoctrineUser $doctrineUser, DomainUser $domainUser): DoctrineUser
    {
        $doctrineUser->setEmail($domainUser->getEmail()->value());
        $doctrineUser->setPasswordHash($domainUser->getPasswordHash()->value());
        $doctrineUser->setFirstName($domainUser->getFirstName());
        $doctrineUser->setLastName($domainUser->getLastName());
        $doctrineUser->setUpdatedAt($domainUser->getUpdatedAt());

        return $doctrineUser;
    }
}

