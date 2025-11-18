<?php

declare(strict_types=1);

namespace App\Tests\Functional\User;

use App\Application\Security\PasswordHasherInterface;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UserProfileControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::ensureKernelShutdown();
        self::bootKernel();

        $container = self::getContainer();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = [
            $entityManager->getClassMetadata(DoctrineUser::class),
        ];

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        self::ensureKernelShutdown();
    }

    public function testGetProfileReturnsCurrentUser(): void
    {
        $client = static::createClient();
        $this->createUser('profile@example.com', 'StrongPass123!', 'John', 'Doe');

        $tokens = $this->loginAndReturnTokens($client, 'profile@example.com', 'StrongPass123!');
        $accessToken = $tokens['accessToken'];

        $client->request(
            'GET',
            '/api/users/me',
            server: ['HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('profile@example.com', $responseData['email'] ?? null);
        self::assertSame('John', $responseData['firstName'] ?? null);
        self::assertSame('Doe', $responseData['lastName'] ?? null);
        self::assertSame('John Doe', $responseData['fullName'] ?? null);
        self::assertArrayHasKey('createdAt', $responseData);
    }

    public function testUpdateProfileChangesName(): void
    {
        $client = static::createClient();
        $this->createUser('profile-update@example.com', 'StrongPass123!', 'John', 'Doe');

        $tokens = $this->loginAndReturnTokens($client, 'profile-update@example.com', 'StrongPass123!');
        $accessToken = $tokens['accessToken'];

        $payload = [
            'firstName' => 'Jane',
            'lastName' => 'Smith',
        ];

        $client->request(
            'PUT',
            '/api/users/me',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken,
            ],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('Jane', $responseData['firstName'] ?? null);
        self::assertSame('Smith', $responseData['lastName'] ?? null);
        self::assertSame('Jane Smith', $responseData['fullName'] ?? null);

        // Fetch again to ensure persistence
        $client->request(
            'GET',
            '/api/users/me',
            server: ['HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $profile = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Jane', $profile['firstName'] ?? null);
        self::assertSame('Smith', $profile['lastName'] ?? null);
    }

    public function testUpdateProfileChangesPassword(): void
    {
        $client = static::createClient();
        $this->createUser('profile-password@example.com', 'StrongPass123!', 'John', 'Doe');

        $tokens = $this->loginAndReturnTokens($client, 'profile-password@example.com', 'StrongPass123!');
        $accessToken = $tokens['accessToken'];

        $payload = [
            'firstName' => 'John',
            'lastName' => 'Doe',
            'currentPassword' => 'StrongPass123!',
            'newPassword' => 'NewStrong123!',
        ];

        $client->request(
            'PUT',
            '/api/users/me',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken,
            ],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        // Old password should no longer work
        $this->loginExpectingUnauthorized($client, 'profile-password@example.com', 'StrongPass123!');

        // New password should succeed
        $this->loginAndReturnTokens($client, 'profile-password@example.com', 'NewStrong123!');
    }

    public function testUpdateProfileRequiresCurrentPasswordForPasswordChange(): void
    {
        $client = static::createClient();
        $this->createUser('profile-require@example.com', 'StrongPass123!', 'John', 'Doe');

        $tokens = $this->loginAndReturnTokens($client, 'profile-require@example.com', 'StrongPass123!');
        $accessToken = $tokens['accessToken'];

        $payload = [
            'firstName' => 'John',
            'lastName' => 'Doe',
            'newPassword' => 'AnotherStrong123!',
        ];

        $client->request(
            'PUT',
            '/api/users/me',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken,
                'HTTP_ACCEPT_LANGUAGE' => 'uk',
            ],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $responseData = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Щоб змінити пароль, потрібно вказати поточний пароль.', $responseData['error'] ?? null);
    }

    /**
     * @return array{accessToken: string, refreshToken: string}
     */
    private function loginAndReturnTokens($client, string $email, string $password): array
    {
        $response = $this->sendLoginRequest($client, $email, $password);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{accessToken: string, refreshToken: string} $tokens */
        $tokens = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $tokens;
    }

    private function loginExpectingUnauthorized($client, string $email, string $password): void
    {
        $response = $this->sendLoginRequest($client, $email, $password);
        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    private function sendLoginRequest($client, string $email, string $password): Response
    {
        $payload = [
            'email' => $email,
            'password' => $password,
        ];

        $client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        return $client->getResponse();
    }

    private function createUser(string $email, string $plainPassword, string $firstName, string $lastName): void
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
            $firstName,
            $lastName
        );

        $userRepository->save($user);
    }
}

