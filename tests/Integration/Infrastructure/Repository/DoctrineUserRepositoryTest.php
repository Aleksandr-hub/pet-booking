<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Repository;

use App\Application\Security\PasswordHasherInterface;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineUserRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private UserRepositoryInterface $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::$kernel->getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        $this->entityManager = $registry->getManager();

        /** @var UserRepositoryInterface $repository */
        $repository = $container->get(UserRepositoryInterface::class);
        $this->repository = $repository;

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getClassMetadata(DoctrineUser::class);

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

    public function testSaveAndFind(): void
    {
        $user = User::create(
            Email::fromString('integration@example.com'),
            PasswordHash::fromHash($this->hash('secret123')),
            'Integration',
            'Test'
        );

        $this->repository->save($user);
        $this->entityManager->clear();

        $loaded = $this->repository->findById($user->getId());

        self::assertNotNull($loaded);
        self::assertSame((string) $user->getId(), (string) $loaded->getId());
        self::assertSame('integration@example.com', (string) $loaded->getEmail());
    }

    public function testExistsByEmail(): void
    {
        $email = Email::fromString('exists@example.com');
        $user = User::create(
            $email,
            PasswordHash::fromHash($this->hash('secret123')),
            'Existing',
            'User'
        );

        $this->repository->save($user);
        $this->entityManager->clear();

        self::assertTrue($this->repository->existsByEmail($email));
        self::assertFalse($this->repository->existsByEmail(Email::fromString('other@example.com')));
    }

    private function hash(string $plain): string
    {
        $container = self::$kernel->getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        /** @var PasswordHasherInterface $hasher */
        $hasher = $container->get(PasswordHasherInterface::class);

        return $hasher->hash($plain);
    }
}

