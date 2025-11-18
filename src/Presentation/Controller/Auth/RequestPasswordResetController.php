<?php

declare(strict_types=1);

namespace App\Presentation\Controller\Auth;

use App\Application\User\RequestPasswordReset;
use App\Presentation\Form\RequestPasswordResetType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RequestPasswordResetController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private RequestPasswordReset $requestPasswordReset,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/auth/password/request-reset', name: 'api_auth_request_password_reset', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(RequestPasswordResetType::class);
        $form->submit($payload);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $command = $form->getData();

        ($this->requestPasswordReset)($command);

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

