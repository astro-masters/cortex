<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class PermissionVoter extends Voter
{
    public function __construct(private readonly PermissionRegistry $permissions)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->permissions->supports($attribute);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $user->hasPermission($attribute);
    }
}
