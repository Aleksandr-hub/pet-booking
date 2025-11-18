<?php

declare(strict_types=1);

namespace App\Presentation\Controller\Auth;

use App\Application\User\Command\RegisterUserCommand;
use App\Application\User\Exception\EmailAlreadyInUseException;
use App\Application\User\RegisterUser;
use App\Presentation\Form\RegisterUserType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RegisterUserController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private RegisterUser $registerUser,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/auth/register', name: 'api_auth_register', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(RegisterUserType::class);
        $form->submit($payload);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $form->getData();

        $command = new RegisterUserCommand(
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            (string) ($data['firstName'] ?? ''),
            (string) ($data['lastName'] ?? '')
        );

        try {
            $user = ($this->registerUser)($command);
        } catch (EmailAlreadyInUseException $exception) {
            return $this->json([
                'error' => $this->translator->trans('error.email_in_use', ['%email%' => $command->email]),
            ], JsonResponse::HTTP_CONFLICT);
        }

        return $this->json(
            [
                'id' => (string) $user->getId(),
                'email' => (string) $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'createdAt' => $user->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
            JsonResponse::HTTP_CREATED
        );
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

