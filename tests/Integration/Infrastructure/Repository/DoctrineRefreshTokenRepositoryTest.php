<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Repository;

use App\Domain\Entity\RefreshToken;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\ValueObject\UserId;
use App\Infrastructure\Doctrine\Entity\RefreshToken as DoctrineRefreshToken;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineRefreshTokenRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private RefreshTokenRepositoryInterface $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        $this->entityManager = $registry->getManager();

        /** @var RefreshTokenRepositoryInterface $repository */
        $this->repository = $container->get(RefreshTokenRepositoryInterface::class);

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getClassMetadata(DoctrineRefreshToken::class);

        $schemaTool->dropSchema([$metadata]);
        $schemaTool->createSchema([$metadata]);
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            $this->entityManager->close();
        }

        parent::tearDown();
    }

    public function testSaveAndFindByTokenHash(): void
    {
        $userId = UserId::generate();
        $tokenString = 'refresh-token';
        $refreshToken = RefreshToken::create(
            $userId,
            hash('sha256', $tokenString),
            new DateTimeImmutable('+10 minutes')
        );

        $this->repository->save($refreshToken);

        $found = $this->repository->findByTokenHash(hash('sha256', $tokenString));

        self::assertNotNull($found);
        self::assertSame($refreshToken->getId()->value(), $found->getId()->value());
        self::assertSame($refreshToken->getTokenHash(), $found->getTokenHash());
    }

    public function testDeleteAllForUser(): void
    {
        $userId = UserId::generate();

        $first = RefreshToken::create(
            $userId,
            hash('sha256', 'first-token'),
            new DateTimeImmutable('+10 minutes')
        );

        $second = RefreshToken::create(
            $userId,
            hash('sha256', 'second-token'),
            new DateTimeImmutable('+20 minutes')
        );

        $this->repository->save($first);
        $this->repository->save($second);

        $this->repository->deleteAllForUser($userId);

        self::assertNull($this->repository->findByTokenHash(hash('sha256', 'first-token')));
        self::assertNull($this->repository->findByTokenHash(hash('sha256', 'second-token')));
    }
}

