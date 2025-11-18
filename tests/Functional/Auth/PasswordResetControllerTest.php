<?php

declare(strict_types=1);

namespace App\Tests\Functional\Auth;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\PasswordResetNotifierInterface;
use App\Application\User\PasswordResetTokenGeneratorInterface;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Infrastructure\Doctrine\Entity\PasswordResetToken as DoctrinePasswordResetToken;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class PasswordResetControllerTest extends WebTestCase
{
    public const TEST_TOKEN = 'functional-reset-token';

    protected function setUp(): void
    {
        parent::setUp();
        self::ensureKernelShutdown();
        self::bootKernel();

        $container = self::getContainer();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get('doctrine.orm.entity_manager');

        $schemaTool = new SchemaTool($entityManager);
        $metadata = [
            $entityManager->getClassMetadata(DoctrineUser::class),
            $entityManager->getClassMetadata(DoctrinePasswordResetToken::class),
        ];

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        self::ensureKernelShutdown();
    }

    public function testRequestAndResetPasswordFlow(): void
    {
        $client = static::createClient();
        $this->configureTestServices();
        $this->createUser('reset@example.com', 'OldPassword123');

        $client->request(
            'POST',
            '/api/auth/password/request-reset',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'reset@example.com'], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $token = self::TEST_TOKEN;
        self::assertNotNull($token);

        $client->request(
            'POST',
            '/api/auth/password/reset',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'token' => self::TEST_TOKEN,
                'newPassword' => 'NewPassword321',
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    public function testResetWithInvalidTokenReturnsError(): void
    {
        $client = static::createClient();
        $this->configureTestServices();

        $client->request(
            'POST',
            '/api/auth/password/reset',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'token' => 'invalid',
                'newPassword' => 'NewPassword321',
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function createUser(string $email, string $plainPassword): void
    {
        $container = self::getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        /** @var UserRepositoryInterface $userRepository */
        $userRepository = $container->get(UserRepositoryInterface::class);

        /** @var PasswordHasherInterface $passwordHasher */
        $passwordHasher = $container->get(PasswordHasherInterface::class);

        $hashedPassword = $passwordHasher->hash($plainPassword);

        $user = User::create(
            Email::fromString($email),
            PasswordHash::fromHash($hashedPassword),
            'Reset',
            'User'
        );

        $userRepository->save($user);
    }

    private function configureTestServices(): void
    {
        $container = self::getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        $container->set(PasswordResetTokenGeneratorInterface::class, new class implements PasswordResetTokenGeneratorInterface {
            public function generate(): string
            {
                return \App\Tests\Functional\Auth\PasswordResetControllerTest::TEST_TOKEN;
            }
        });

        $container->set(PasswordResetNotifierInterface::class, new class implements PasswordResetNotifierInterface {
            public function send(User $user, \App\Domain\Entity\PasswordResetToken $token, string $plainToken): void
            {
            }
        });
    }
}

