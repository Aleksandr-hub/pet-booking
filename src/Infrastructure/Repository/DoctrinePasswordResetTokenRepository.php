<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\PasswordResetToken as DomainPasswordResetToken;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\ValueObject\UserId;
use App\Infrastructure\Doctrine\Entity\PasswordResetToken as DoctrinePasswordResetToken;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrinePasswordResetTokenRepository implements PasswordResetTokenRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function save(DomainPasswordResetToken $token): void
    {
        $entity = $this->entityManager->find(DoctrinePasswordResetToken::class, $token->getId()->value());

        if ($entity === null) {
            $entity = DoctrinePasswordResetToken::fromDomain($token);
            $this->entityManager->persist($entity);
        } else {
            $entity->setTokenHash($token->getTokenHash());
            $entity->setExpiresAt($token->getExpiresAt());
            $entity->setCreatedAt($token->getCreatedAt());
            $entity->setUsedAt($token->getUsedAt());
        }

        $this->entityManager->flush();
    }

    public function findByHash(string $tokenHash): ?DomainPasswordResetToken
    {
        $repository = $this->entityManager->getRepository(DoctrinePasswordResetToken::class);

        /** @var DoctrinePasswordResetToken|null $entity */
        $entity = $repository->findOneBy(['tokenHash' => $tokenHash]);

        return $entity?->toDomain();
    }

    public function delete(DomainPasswordResetToken $token): void
    {
        $entity = $this->entityManager->find(DoctrinePasswordResetToken::class, $token->getId()->value());

        if ($entity !== null) {
            $this->entityManager->remove($entity);
            $this->entityManager->flush();
        }
    }

    public function deleteAllForUser(UserId $userId): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(DoctrinePasswordResetToken::class, 'prt')
            ->where('prt.userId = :userId')
            ->setParameter('userId', $userId->value())
            ->getQuery()
            ->execute();
    }
}

