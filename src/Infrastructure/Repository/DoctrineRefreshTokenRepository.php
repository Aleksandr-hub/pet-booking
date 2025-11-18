<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\RefreshToken as DomainRefreshToken;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\ValueObject\UserId;
use App\Infrastructure\Doctrine\Entity\RefreshToken as DoctrineRefreshToken;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineRefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function save(DomainRefreshToken $refreshToken): void
    {
        $doctrineRefreshToken = DoctrineRefreshToken::fromDomain($refreshToken);
        $this->entityManager->persist($doctrineRefreshToken);
        $this->entityManager->flush();
    }

    public function findByTokenHash(string $tokenHash): ?DomainRefreshToken
    {
        $repository = $this->entityManager->getRepository(DoctrineRefreshToken::class);

        /** @var DoctrineRefreshToken|null $refreshToken */
        $refreshToken = $repository->findOneBy(['tokenHash' => $tokenHash]);

        return $refreshToken?->toDomain();
    }

    public function delete(DomainRefreshToken $refreshToken): void
    {
        $entity = $this->entityManager->find(DoctrineRefreshToken::class, $refreshToken->getId()->value());

        if ($entity !== null) {
            $this->entityManager->remove($entity);
            $this->entityManager->flush();
        }
    }

    public function deleteAllForUser(UserId $userId): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(DoctrineRefreshToken::class, 'rt')
            ->where('rt.userId = :userId')
            ->setParameter('userId', $userId->value())
            ->getQuery()
            ->execute();
    }
}

