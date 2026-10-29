<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\UpdPreviewRequest;
use Cortex\Module\Inventory\Api\Dto\UpdConfirmRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\UpdImportManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, object> */
final readonly class UpdImportProcessor implements ProcessorInterface
{
    public function __construct(private UpdImportManager $manager, private Security $security) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($data instanceof UpdPreviewRequest) {
            return $this->manager->preview($data->fileId, $actor, $data->contractId);
        }
        if ($data instanceof UpdConfirmRequest) {
            if ($data->estimateVersionId !== null && !$this->security->isGranted('estimate.view')) {
                throw new InventoryException('Нет доступа к смете.', Response::HTTP_FORBIDDEN, 'estimate_view_denied');
            }
            return $this->manager->confirm($data, $actor);
        }
        throw new \LogicException('Некорректный запрос импорта УПД.');
    }
}
