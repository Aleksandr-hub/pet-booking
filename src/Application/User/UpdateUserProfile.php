<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\UpdateUserProfileCommand;
use App\Application\User\Exception\CurrentPasswordRequiredException;
use App\Application\User\Exception\InvalidCurrentPasswordException;
use App\Application\User\Exception\PasswordUnchangedException;
use App\Application\User\Exception\UserNotFoundException;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\UserId;

final readonly class UpdateUserProfile
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private RefreshTokenRepositoryInterface $refreshTokenRepository
    ) {
    }

    public function __invoke(UserId $userId, UpdateUserProfileCommand $command): UserProfile
    {
        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            throw UserNotFoundException::create();
        }

        $user->updateName($command->firstName, $command->lastName);

        $newPassword = $this->normalizeOptionalString($command->newPassword);
        $currentPassword = $this->normalizeOptionalString($command->currentPassword);

        if ($newPassword !== null) {
            if ($currentPassword === null) {
                throw CurrentPasswordRequiredException::create();
            }

            $isCurrentPasswordValid = $this->passwordHasher->verify(
                $user->getPasswordHash()->value(),
                $currentPassword
            );

            if (!$isCurrentPasswordValid) {
                throw InvalidCurrentPasswordException::create();
            }

            $newPasswordHash = PasswordHash::fromHash($this->passwordHasher->hash($newPassword));

            try {
                $user->changePassword($newPasswordHash);
            } catch (\DomainException $exception) {
                if ($exception->getMessage() === 'New password must be different from current password') {
                    throw PasswordUnchangedException::create();
                }

                throw $exception;
            }

            $this->refreshTokenRepository->deleteAllForUser($user->getId());
        }

        $this->userRepository->save($user);

        return UserProfile::fromDomainUser($user);
    }

    private function normalizeOptionalString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}

