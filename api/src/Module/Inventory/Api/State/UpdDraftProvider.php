<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\UpdDraftManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class UpdDraftProvider implements ProviderInterface
{
    public function __construct(private UpdDraftManager $manager, private Security $security)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        return $this->manager->get((string) ($uriVariables['id'] ?? ''), $actor);
    }
}
