<?php

declare(strict_types=1);

namespace App\Tests\Functional\Auth;

use App\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Doctrine\Entity\User as DoctrineUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class RegisterUserControllerTest extends WebTestCase
{
    public function testRegisterUserReturnsCreatedResponse(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        $payload = [
            'email' => 'functional@example.com',
            'password' => 'strongPassword123',
            'firstName' => 'Functional',
            'lastName' => 'Test',
        ];

        $client->request(
            'POST',
            '/api/auth/register',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        self::assertIsArray($responseData);
        self::assertSame('functional@example.com', $responseData['email'] ?? null);
        self::assertSame('Functional', $responseData['firstName'] ?? null);
        self::assertSame('Test', $responseData['lastName'] ?? null);
    }

    public function testRegisterUserReturnsValidationErrors(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        $client->request(
            'POST',
            '/api/auth/register',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $responseData = json_decode($client->getResponse()->getContent(), true);

        self::assertIsArray($responseData);
        self::assertArrayHasKey('errors', $responseData);
    }

    public function testRegisterUserReturnsConflictWhenEmailExists(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        $payload = [
            'email' => 'existing@example.com',
            'password' => 'strongPassword123',
            'firstName' => 'First',
            'lastName' => 'User',
        ];

        $client->request(
            'POST',
            '/api/auth/register',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request(
            'POST',
            '/api/auth/register',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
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
        $metadata = $entityManager->getClassMetadata(DoctrineUser::class);

        $schemaTool->dropSchema([$metadata]);
        $schemaTool->createSchema([$metadata]);
    }
}

