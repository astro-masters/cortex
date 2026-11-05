<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\UpdDraftCreateRequest;
use Cortex\Module\Inventory\Api\Dto\UpdDraftUpdateRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\UpdDraftManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, object> */
final readonly class UpdDraftProcessor implements ProcessorInterface
{
    public function __construct(private UpdDraftManager $manager, private Security $security)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($data instanceof UpdDraftCreateRequest) {
            return $this->manager->create($data->fileId, $actor);
        }
        if ($data instanceof UpdDraftUpdateRequest) {
            return $this->manager->save((string) ($uriVariables['id'] ?? ''), $data->assignments, $actor);
        }
        if (!$this->security->isGranted('estimate.view')) {
            throw new InventoryException('Нет доступа к смете.', Response::HTTP_FORBIDDEN, 'estimate_view_denied');
        }
        return $this->manager->post((string) ($uriVariables['id'] ?? ''), $actor);
    }
}
