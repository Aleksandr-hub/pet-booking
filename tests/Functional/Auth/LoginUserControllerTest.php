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

final class LoginUserControllerTest extends WebTestCase
{
    public function testLoginReturnsTokenPair(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('login@example.com', 'StrongPass123!');

        $payload = [
            'email' => 'login@example.com',
            'password' => 'StrongPass123!',
        ];

        $client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($responseData);
        self::assertSame('Bearer', $responseData['tokenType'] ?? null);
        self::assertArrayHasKey('accessToken', $responseData);
        self::assertArrayHasKey('refreshToken', $responseData);
        self::assertNotEmpty($responseData['accessToken']);
        self::assertNotEmpty($responseData['refreshToken']);
    }

    public function testLoginFailsWithInvalidCredentials(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('login@example.com', 'StrongPass123!');

        $payload = [
            'email' => 'login@example.com',
            'password' => 'WrongPassword',
        ];

        $client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($responseData);
        self::assertSame('Invalid email or password.', $responseData['error'] ?? null);
    }

    public function testLoginReturnsValidationErrors(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        $client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($responseData);
        self::assertArrayHasKey('errors', $responseData);
    }

    public function testLoginErrorMessageRespectsAcceptLanguage(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('login-locale@example.com', 'StrongPass123!');

        $payload = [
            'email' => 'login-locale@example.com',
            'password' => 'WrongPassword',
        ];

        $client->request(
            'POST',
            '/api/auth/login',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT_LANGUAGE' => 'uk-UA,uk;q=0.9,en;q=0.8',
            ],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($responseData);
        self::assertSame('Некоректний email або пароль.', $responseData['error'] ?? null);
    }

    private function resetDatabase(): void
    {
        $container = static::getContainer();
        if ($container->has('test.service_container')) {
            $container = $container->get('test.service_container');
        }

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = [
            $entityManager->getClassMetadata(DoctrineUser::class),
            $entityManager->getClassMetadata(DoctrineRefreshToken::class),
        ];

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function createUser(string $email, string $plainPassword): void
    {
        $container = static::getContainer();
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
            'Login',
            'User'
        );

        $repository->save($user);
    }
}

