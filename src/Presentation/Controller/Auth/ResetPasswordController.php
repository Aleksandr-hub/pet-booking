<?php

declare(strict_types=1);

namespace App\Presentation\Controller\Auth;

use App\Application\User\Exception\PasswordResetTokenExpiredException;
use App\Application\User\Exception\PasswordResetTokenUsedException;
use App\Application\User\ResetPassword;
use App\Presentation\Form\ResetPasswordType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ResetPasswordController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private ResetPassword $resetPassword,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/auth/password/reset', name: 'api_auth_reset_password', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(ResetPasswordType::class);
        $form->submit($payload);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $command = $form->getData();

        try {
            ($this->resetPassword)($command);
        } catch (PasswordResetTokenExpiredException|PasswordResetTokenUsedException $exception) {
            return $this->json([
                'error' => $this->translator->trans(match (true) {
                    $exception instanceof PasswordResetTokenExpiredException => 'error.password_reset_expired',
                    $exception instanceof PasswordResetTokenUsedException => 'error.password_reset_used',
                    default => 'error.password_reset_expired',
                }),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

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

