<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Domain\Entity\PasswordResetLink;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class PasswordResetTokenSigner
{
    public function __construct(#[Autowire(env: 'APP_SECRET')] private string $secret)
    {
    }

    public function token(PasswordResetLink $link): string
    {
        $id = $link->getId()->toRfc4122();
        $payload = 'cortex.password-reset.v1:'.$id.':'.$link->getUser()->getId()->toRfc4122();

        return $id.'.'.hash_hmac('sha256', $payload, $this->secret);
    }

    public function idFromToken(string $token): ?Uuid
    {
        if (!preg_match('/^([0-9a-f-]{36})\.[0-9a-f]{64}$/D', $token, $matches) || !Uuid::isValid($matches[1])) {
            return null;
        }

        return Uuid::fromString($matches[1]);
    }

    public function isValid(string $token, PasswordResetLink $link): bool
    {
        return hash_equals($this->token($link), $token);
    }
}
