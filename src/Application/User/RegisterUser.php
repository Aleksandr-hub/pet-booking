<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\RegisterUserCommand;
use App\Application\User\Exception\EmailAlreadyInUseException;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;

final class RegisterUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher
    ) {
    }

    public function __invoke(RegisterUserCommand $command): User
    {
        $email = Email::fromString($command->email);

        if ($this->userRepository->existsByEmail($email)) {
            throw EmailAlreadyInUseException::forEmail($command->email);
        }

        $hashedPassword = $this->passwordHasher->hash($command->password);
        $passwordHash = PasswordHash::fromHash($hashedPassword);

        $user = User::create(
            $email,
            $passwordHash,
            $command->firstName,
            $command->lastName
        );

        $this->userRepository->save($user);

        return $user;
    }
}


