<?php

declare(strict_types=1);

namespace App\Presentation\Controller\Auth;

use App\Application\Security\TokenManagerInterface;
use App\Application\User\Command\LogoutUserCommand;
use App\Application\User\LogoutUser;
use App\Presentation\Form\LogoutUserType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class LogoutUserController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private TokenManagerInterface $tokenManager,
        private LogoutUser $logoutUser,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/auth/logout', name: 'api_auth_logout', methods: ['POST'])]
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

        $payloadBody = json_decode($request->getContent(), true);

        if (!is_array($payloadBody)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(LogoutUserType::class);
        $form->submit($payloadBody);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $refreshToken = (string) $form->get('refreshToken')->getData();

        $command = new LogoutUserCommand($refreshToken, $userId);

        ($this->logoutUser)($command);

        return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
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
}

