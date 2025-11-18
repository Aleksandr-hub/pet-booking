<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\User\Exception\UserNotFoundException;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\UserId;

final readonly class GetUserProfile
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {
    }

    public function __invoke(UserId $userId): UserProfile
    {
        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            throw UserNotFoundException::create();
        }

        return UserProfile::fromDomainUser($user);
    }
}

