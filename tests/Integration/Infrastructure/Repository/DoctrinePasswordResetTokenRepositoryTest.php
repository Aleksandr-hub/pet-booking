<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Repository;

use App\Domain\Entity\PasswordResetToken;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\ValueObject\UserId;
use App\Infrastructure\Doctrine\Entity\PasswordResetToken as DoctrinePasswordResetToken;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrinePasswordResetTokenRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private PasswordResetTokenRepositoryInterface $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        $this->entityManager = $registry->getManager();

        /** @var PasswordResetTokenRepositoryInterface $repository */
        $this->repository = $container->get(PasswordResetTokenRepositoryInterface::class);

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getClassMetadata(DoctrinePasswordResetToken::class);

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

    public function testSaveAndFindByHash(): void
    {
        $userId = UserId::generate();
        $token = PasswordResetToken::create(
            $userId,
            hash('sha256', 'token'),
            new DateTimeImmutable('+10 minutes')
        );

        $this->repository->save($token);

        $found = $this->repository->findByHash(hash('sha256', 'token'));

        self::assertNotNull($found);
        self::assertSame($token->getId()->value(), $found->getId()->value());
    }

    public function testDeleteAllForUser(): void
    {
        $userId = UserId::generate();

        $first = PasswordResetToken::create(
            $userId,
            hash('sha256', 'token1'),
            new DateTimeImmutable('+10 minutes')
        );

        $second = PasswordResetToken::create(
            $userId,
            hash('sha256', 'token2'),
            new DateTimeImmutable('+20 minutes')
        );

        $this->repository->save($first);
        $this->repository->save($second);

        $this->repository->deleteAllForUser($userId);

        self::assertNull($this->repository->findByHash(hash('sha256', 'token1')));
        self::assertNull($this->repository->findByHash(hash('sha256', 'token2')));
    }
}

