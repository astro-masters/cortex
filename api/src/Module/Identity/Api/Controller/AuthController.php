<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Controller;

use Cortex\Module\Identity\Api\Dto\ChangePasswordRequest;
use Cortex\Module\Identity\Api\Dto\ConfirmPasswordResetRequest;
use Cortex\Module\Identity\Api\Dto\RequestPasswordResetRequest;
use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\PasswordResetService;
use Cortex\Module\Identity\Application\Service\RefreshSessionManager;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Application\Service\UserResourceFactory;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Security\AuthCookieManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly RefreshSessionManager $refreshSessions,
        private readonly AuthCookieManager $cookies,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly UserResourceFactory $resources,
    ) {
    }

    #[Route('/refresh', name: 'Identity.AuthRefresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        $token = $request->cookies->get(AuthCookieManager::REFRESH_COOKIE);
        $rotated = is_string($token)
            ? $this->refreshSessions->rotate($token, $request->headers->get('User-Agent'), $request->getClientIp())
            : null;
        if ($rotated === null || $rotated['user']->getStatus() !== UserStatus::Active) {
            $response = $this->json(['type' => 'invalid_refresh_token', 'status' => 401, 'detail' => 'Сессия истекла.'], 401);
            $this->cookies->clear($response);

            return $response;
        }

        $response = $this->json(['user' => $this->resources->create($rotated['user'])]);
        $this->cookies->setAccess($response, $this->jwtManager->create($rotated['user']));
        $this->cookies->setRefresh($response, $rotated['token']);
        32
            |> random_bytes(...)
            |> base64_encode(...)
            |> (fn($x) => strtr($x, '+/', '-_'))
            |> (fn($x) => rtrim($x, '='))
            |> (fn($x) => $this->cookies->setCsrf($response, $x));

        return $response;
    }

    #[Route('/logout', name: 'Identity.Logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $token = $request->cookies->get(AuthCookieManager::REFRESH_COOKIE);
        if (is_string($token)) {
            $this->refreshSessions->revoke($token);
        }
        $response = $this->json(null, Response::HTTP_NO_CONTENT);
        $this->cookies->clear($response);

        return $response;
    }

    #[Route('/logout-all', name: 'Identity.LogoutAll', methods: ['POST'])]
    public function logoutAll(): JsonResponse
    {
        $user = $this->currentUser();
        $this->refreshSessions->revokeAll($user);
        $response = $this->json(null, Response::HTTP_NO_CONTENT);
        $this->cookies->clear($response);

        return $response;
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new IdentityException('Требуется авторизация.', 401, 'authentication_required');
        }

        return $user;
    }

    #[Route('/me', name: 'Identity.Me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->json(['user' => $this->resources->create($this->currentUser())]);
    }

    #[Route('/impersonate/{id}', name: 'Identity.Impersonate', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function impersonate(string $id, UserRepository $users, Request $request): JsonResponse
    {
        $target = $users->findById($id);
        if ($target === null || $target->getStatus() !== UserStatus::Active) {
            throw new IdentityException('Активный пользователь не найден.', Response::HTTP_NOT_FOUND, 'user_not_found');
        }
        $session = $this->refreshSessions->create($target, $request->headers->get('User-Agent'), $request->getClientIp());
        $this->refreshSessions->flush();
        $response = $this->json(['user' => $this->resources->create($target)]);
        $this->cookies->setAccess($response, $this->jwtManager->create($target));
        $this->cookies->setRefresh($response, $session['token']);
        $this->cookies->setCsrf($response, rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
        return $response;
    }

    #[Route('/change-password', name: 'Identity.ChangePassword', methods: ['POST'])]
    public function changePassword(
        #[MapRequestPayload] ChangePasswordRequest $payload,
        UserPasswordHasherInterface $passwordHasher,
        UserManager $users,
    ): JsonResponse {
        $user = $this->currentUser();
        if (!$passwordHasher->isPasswordValid($user, $payload->currentPassword)) {
            throw new IdentityException('Текущий пароль указан неверно.', 422, 'invalid_current_password');
        }
        $users->changePassword($user, $payload->newPassword);
        $response = $this->json(null, Response::HTTP_NO_CONTENT);
        $this->cookies->clear($response);

        return $response;
    }

    #[Route('/password-reset/request', name: 'Identity.PasswordResetRequest', methods: ['POST'])]
    public function requestPasswordReset(
        #[MapRequestPayload] RequestPasswordResetRequest $payload,
        PasswordResetService $passwordReset,
    ): JsonResponse {
        $passwordReset->request($payload->method, $payload->contact);

        return $this->json([
            'message' => 'Если учётная запись найдена, инструкция придёт на её электронную почту.',
        ], Response::HTTP_ACCEPTED);
    }

    #[Route('/password-reset/confirm', name: 'Identity.PasswordResetConfirm', methods: ['POST'])]
    public function confirmPasswordReset(
        #[MapRequestPayload] ConfirmPasswordResetRequest $payload,
        PasswordResetService $passwordReset,
    ): JsonResponse {
        $passwordReset->confirm($payload->token, $payload->newPassword);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
