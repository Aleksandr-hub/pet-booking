<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\RegisterUserCommand;
use App\Application\User\Exception\EmailAlreadyInUseException;
use App\Application\User\RegisterUser;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class RegisterUserTest extends TestCase
{
    private UserRepositoryInterface&MockObject $repository;
    private PasswordHasherInterface&MockObject $passwordHasher;
    private RegisterUser $registerUser;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(UserRepositoryInterface::class);
        $this->passwordHasher = $this->createMock(PasswordHasherInterface::class);

        $this->registerUser = new RegisterUser(
            $this->repository,
            $this->passwordHasher
        );
    }

    public function testItRegistersNewUser(): void
    {
        $command = new RegisterUserCommand(
            'user@example.com',
            'secret123',
            'John',
            'Doe'
        );

        $this->repository
            ->expects(self::once())
            ->method('existsByEmail')
            ->with(Email::fromString('user@example.com'))
            ->willReturn(false);

        $hashedPassword = password_hash('secret123', PASSWORD_BCRYPT);
        self::assertNotFalse($hashedPassword);

        $this->passwordHasher
            ->expects(self::once())
            ->method('hash')
            ->with('secret123')
            ->willReturn($hashedPassword);

        $this->repository
            ->expects(self::once())
            ->method('save')
            ->with(self::isInstanceOf(User::class));

        $user = ($this->registerUser)($command);

        self::assertSame('user@example.com', (string) $user->getEmail());
        self::assertSame('John', $user->getFirstName());
        self::assertSame('Doe', $user->getLastName());
    }

    public function testItThrowsWhenEmailAlreadyInUse(): void
    {
        $command = new RegisterUserCommand(
            'user@example.com',
            'secret123',
            'John',
            'Doe'
        );

        $this->repository
            ->method('existsByEmail')
            ->willReturn(true);

        $this->expectException(EmailAlreadyInUseException::class);

        ($this->registerUser)($command);
    }
}

