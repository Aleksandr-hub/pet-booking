<?php

declare(strict_types=1);

namespace App\Presentation\Controller\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\User\Exception\UserNotFoundException;
use App\Application\User\GetUserProfile;
use App\Application\User\UserProfile;
use App\Domain\ValueObject\UserId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class GetUserProfileController extends AbstractController
{
    public function __construct(
        private TokenManagerInterface $tokenManager,
        private GetUserProfile $getUserProfile,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/users/me', name: 'api_users_me_get', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $authorizationHeader = $request->headers->get('Authorization');

        if (!$authorizationHeader || !str_starts_with($authorizationHeader, 'Bearer ')) {
            return $this->json(['error' => $this->translator->trans('error.missing_authorization')], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $accessToken = trim(substr($authorizationHeader, 7));

        try {
            $payload = $this->tokenManager->decode($accessToken);
        } catch (\Throwable $exception) {
            return $this->json(['error' => $this->translator->trans('error.invalid_access_token')], JsonResponse::HTTP_UNAUTHORIZED);
        }

        if (($payload['type'] ?? null) !== 'access') {
            return $this->json(['error' => $this->translator->trans('error.access_token_required')], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $userId = $payload['sub'] ?? null;

        if (!is_string($userId) || $userId === '') {
            return $this->json(['error' => $this->translator->trans('error.access_token_subject_missing')], JsonResponse::HTTP_UNAUTHORIZED);
        }

        try {
            $profile = ($this->getUserProfile)(UserId::fromString($userId));
        } catch (UserNotFoundException $exception) {
            return $this->json(['error' => $this->translator->trans('error.user_not_found')], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($this->formatProfileResponse($profile));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfileResponse(UserProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'email' => $profile->email,
            'firstName' => $profile->firstName,
            'lastName' => $profile->lastName,
            'fullName' => $profile->fullName,
            'createdAt' => $profile->createdAt->format(\DateTimeInterface::ATOM),
            'updatedAt' => $profile->updatedAt?->format(\DateTimeInterface::ATOM),
        ];
    }
}

