<?php

declare(strict_types=1);

namespace App\Tests\Functional\Auth;

use App\Application\Security\PasswordHasherInterface;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Infrastructure\Doctrine\Entity\RefreshToken as DoctrineRefreshToken;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class RefreshAccessTokenControllerTest extends WebTestCase
{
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
            $entityManager->getClassMetadata(DoctrineRefreshToken::class),
        ];

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        self::ensureKernelShutdown();
    }

    public function testRefreshReturnsNewTokenPair(): void
    {
        $client = static::createClient();
        $this->createUser('refresh@example.com', 'StrongPass123!');

        $loginPayload = [
            'email' => 'refresh@example.com',
            'password' => 'StrongPass123!',
        ];

        $client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($loginPayload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $loginResponse = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('refreshToken', $loginResponse);
        $oldRefreshToken = $loginResponse['refreshToken'];

        $client->request(
            'POST',
            '/api/auth/refresh',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['refreshToken' => $oldRefreshToken], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $refreshResponse = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('accessToken', $refreshResponse);
        self::assertArrayHasKey('refreshToken', $refreshResponse);
        self::assertNotSame($oldRefreshToken, $refreshResponse['refreshToken']);
    }

    public function testRefreshReturnsUnauthorizedForInvalidToken(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/auth/refresh',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['refreshToken' => 'invalid'], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    private function createUser(string $email, string $plainPassword): void
    {
        $container = self::getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        /** @var UserRepositoryInterface $repository */
        $repository = $container->get(UserRepositoryInterface::class);

        /** @var PasswordHasherInterface $passwordHasher */
        $passwordHasher = $container->get(PasswordHasherInterface::class);

        $hashedPassword = $passwordHasher->hash($plainPassword);
        $user = User::create(
            Email::fromString($email),
            PasswordHash::fromHash($hashedPassword),
            'Refresh',
            'User'
        );

        $repository->save($user);
    }
}

