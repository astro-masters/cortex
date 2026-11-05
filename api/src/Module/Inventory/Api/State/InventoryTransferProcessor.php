<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryTransferRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryTransferResource;
use Cortex\Module\Inventory\Application\Service\InventoryTransferManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Cortex\Module\Inventory\Application\Exception\InventoryException;

/** @implements ProcessorInterface<InventoryTransferRequest, InventoryTransferResource> */
final readonly class InventoryTransferProcessor implements ProcessorInterface
{
    public function __construct(private InventoryTransferManager $transfers, private Security $security)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): InventoryTransferResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if (!$data instanceof InventoryTransferRequest) {
            throw new \LogicException('Некорректные данные перемещения.');
        }

        return $this->transfers->transfer($data, $actor);
    }
}
