<?php

declare(strict_types=1);

namespace App\Presentation\Controller\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\User\Command\UpdateUserProfileCommand;
use App\Application\User\Exception\CurrentPasswordRequiredException;
use App\Application\User\Exception\InvalidCurrentPasswordException;
use App\Application\User\Exception\PasswordUnchangedException;
use App\Application\User\Exception\UserNotFoundException;
use App\Application\User\UpdateUserProfile;
use App\Application\User\UserProfile;
use App\Domain\ValueObject\UserId;
use App\Presentation\Form\UpdateUserProfileType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class UpdateUserProfileController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private TokenManagerInterface $tokenManager,
        private UpdateUserProfile $updateUserProfile,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/users/me', name: 'api_users_me_update', methods: ['PUT'])]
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

        $decoded = json_decode($request->getContent(), true);

        if (!is_array($decoded)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(UpdateUserProfileType::class);
        $form->submit($decoded);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var UpdateUserProfileCommand $command */
        $command = $form->getData();

        try {
            $profile = ($this->updateUserProfile)(UserId::fromString($userId), $command);
        } catch (UserNotFoundException $exception) {
            return $this->json(['error' => $this->translator->trans('error.user_not_found')], JsonResponse::HTTP_NOT_FOUND);
        } catch (CurrentPasswordRequiredException $exception) {
            return $this->json(['error' => $this->translator->trans('error.current_password_required')], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (InvalidCurrentPasswordException $exception) {
            return $this->json(['error' => $this->translator->trans('error.current_password_invalid')], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (PasswordUnchangedException $exception) {
            return $this->json(['error' => $this->translator->trans('error.password_same')], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json($this->formatProfileResponse($profile), JsonResponse::HTTP_OK);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function collectFormErrors(FormInterface $form): array
    {
        $errors = [];

        foreach ($form->getErrors(true, true) as $error) {
            $formName = $error->getOrigin()?->getName() ?? '';
            $errors[$formName][] = $error->getMessage();
        }

        return $errors;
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

