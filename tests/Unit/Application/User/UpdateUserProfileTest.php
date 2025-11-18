<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\UpdateUserProfileCommand;
use App\Application\User\Exception\CurrentPasswordRequiredException;
use App\Application\User\Exception\InvalidCurrentPasswordException;
use App\Application\User\Exception\PasswordUnchangedException;
use App\Application\User\UpdateUserProfile;
use App\Application\User\UserProfile;
use App\Domain\Entity\User;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\UserId;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class UpdateUserProfileTest extends TestCase
{
    private UserRepositoryInterface&MockObject $userRepository;
    private PasswordHasherInterface&MockObject $passwordHasher;
    private RefreshTokenRepositoryInterface&MockObject $refreshTokenRepository;
    private UpdateUserProfile $useCase;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->passwordHasher = $this->createMock(PasswordHasherInterface::class);
        $this->refreshTokenRepository = $this->createMock(RefreshTokenRepositoryInterface::class);

        $this->useCase = new UpdateUserProfile(
            $this->userRepository,
            $this->passwordHasher,
            $this->refreshTokenRepository
        );
    }

    public function testItUpdatesName(): void
    {
        $hashedPassword = password_hash('StrongPass123!', PASSWORD_BCRYPT);
        $user = $this->createUser('john@example.com', $hashedPassword, 'John', 'Doe');
        $userId = $user->getId();

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->with($userId)
            ->willReturn($user);

        $this->userRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (User $updatedUser): bool {
                return $updatedUser->getFirstName() === 'Jane'
                    && $updatedUser->getLastName() === 'Smith';
            }));

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('deleteAllForUser');

        $command = new UpdateUserProfileCommand('Jane', 'Smith');
        $result = ($this->useCase)($userId, $command);

        self::assertInstanceOf(UserProfile::class, $result);
        self::assertSame('Jane', $result->firstName);
        self::assertSame('Smith', $result->lastName);
    }

    public function testItRequiresCurrentPasswordWhenChangingPassword(): void
    {
        $hashedPassword = password_hash('StrongPass123!', PASSWORD_BCRYPT);
        $user = $this->createUser('john@example.com', $hashedPassword, 'John', 'Doe');

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->willReturn($user);

        $this->expectException(CurrentPasswordRequiredException::class);

        $command = new UpdateUserProfileCommand('John', 'Doe', null, 'NewPassword123!');
        ($this->useCase)($user->getId(), $command);
    }

    public function testItThrowsWhenCurrentPasswordIsInvalid(): void
    {
        $hashedPassword = password_hash('StrongPass123!', PASSWORD_BCRYPT);
        $user = $this->createUser('john@example.com', $hashedPassword, 'John', 'Doe');

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('verify')
            ->with($hashedPassword, 'WrongPassword')
            ->willReturn(false);

        $this->expectException(InvalidCurrentPasswordException::class);

        $command = new UpdateUserProfileCommand('John', 'Doe', 'WrongPassword', 'NewPassword123!');
        ($this->useCase)($user->getId(), $command);
    }

    public function testItThrowsWhenNewPasswordMatchesCurrent(): void
    {
        $hashedPassword = password_hash('CurrentPass123!', PASSWORD_BCRYPT);
        $user = $this->createUser('john@example.com', $hashedPassword, 'John', 'Doe');

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('verify')
            ->with($hashedPassword, 'CurrentPass123!')
            ->willReturn(true);

        $this->passwordHasher
            ->expects(self::once())
            ->method('hash')
            ->with('CurrentPass123!')
            ->willReturn($hashedPassword); // same as current

        $this->expectException(PasswordUnchangedException::class);

        $command = new UpdateUserProfileCommand('John', 'Doe', 'CurrentPass123!', 'CurrentPass123!');
        ($this->useCase)($user->getId(), $command);
    }

    private function createUser(string $email, string $passwordHash, string $firstName, string $lastName): User
    {
        return User::create(
            Email::fromString($email),
            PasswordHash::fromHash($passwordHash),
            $firstName,
            $lastName
        );
    }
}

