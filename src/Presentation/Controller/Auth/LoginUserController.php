<?php

declare(strict_types=1);

namespace App\Presentation\Controller\Auth;

use App\Application\Security\TokenPair;
use App\Application\User\Command\LoginUserCommand;
use App\Application\User\Exception\InvalidCredentialsException;
use App\Application\User\LoginUser;
use App\Presentation\Form\LoginUserType;
use DateTimeInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class LoginUserController extends AbstractController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private LoginUser $loginUser,
        private TranslatorInterface $translator
    ) {
    }

    #[Route('/api/auth/login', name: 'api_auth_login', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(['error' => $this->translator->trans('error.invalid_json')], JsonResponse::HTTP_BAD_REQUEST);
        }

        $form = $this->formFactory->create(LoginUserType::class);
        $form->submit($payload);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'errors' => $this->collectFormErrors($form),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var LoginUserCommand $command */
        $command = $form->getData();

        try {
            $tokenPair = ($this->loginUser)($command);
        } catch (InvalidCredentialsException $exception) {
            return $this->json([
                'error' => $this->translator->trans('error.invalid_credentials'),
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return $this->json(
            $this->formatTokenPairResponse($tokenPair),
            JsonResponse::HTTP_OK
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

    /**
     * @return array<string, string>
     */
    private function formatTokenPairResponse(TokenPair $tokenPair): array
    {
        return [
            'tokenType' => 'Bearer',
            'accessToken' => $tokenPair->accessToken,
            'accessTokenExpiresAt' => $tokenPair->accessTokenExpiresAt->format(DateTimeInterface::ATOM),
            'refreshToken' => $tokenPair->refreshToken,
            'refreshTokenExpiresAt' => $tokenPair->refreshTokenExpiresAt->format(DateTimeInterface::ATOM),
        ];
    }
}

