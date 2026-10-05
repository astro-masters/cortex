<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class SecurityFailureHandler implements AuthenticationEntryPointInterface, AccessDeniedHandlerInterface
{
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new JsonResponse([
            'type' => 'authentication_required',
            'status' => Response::HTTP_UNAUTHORIZED,
            'detail' => 'Требуется авторизация.',
        ], Response::HTTP_UNAUTHORIZED);
    }

    public function handle(Request $request, AccessDeniedException $accessDeniedException): Response
    {
        return new JsonResponse([
            'type' => 'access_denied',
            'status' => Response::HTTP_FORBIDDEN,
            'detail' => 'Недостаточно прав для выполнения операции.',
        ], Response::HTTP_FORBIDDEN);
    }
}
