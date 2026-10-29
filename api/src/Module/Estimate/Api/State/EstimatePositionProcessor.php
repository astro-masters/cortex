<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use Cortex\Shared\Domain\Money\MoneyMath;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimatePositionRequest;
use Cortex\Module\Estimate\Api\Resource\EstimatePositionResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimatePositionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<UpdateEstimatePositionRequest, EstimatePositionResource> */
final readonly class EstimatePositionProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EstimatePositionRepository $positions,
    )
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EstimatePositionResource
    {
        $id = filter_var($uriVariables['id'] ?? null, FILTER_VALIDATE_INT);
        $position = $id === false ? null : $this->entityManager->find(EstimatePosition::class, $id);
        if (!$position instanceof EstimatePosition) {
            throw new EstimateException('Позиция сметы не найдена.', Response::HTTP_NOT_FOUND, 'estimate_position_not_found');
        }
        $position->update(
            $data->name,
            $data->unit,
            $data->quantity,
            $data->materialUnitPrice,
            $data->workUnitPrice,
            $data->note,
        );

        $allPositions = $this->positions->findForVersion($position->getVersion());
        $positionsByParent = [];
        foreach ($allPositions as $child) {
            $parentId = $child->getParent()?->getId();
            if ($parentId !== null) {
                $positionsByParent[$parentId][] = $child;
            }
        }
        $parent = $position->getParent();
        while ($parent !== null) {
            $materialTotal = '0';
            $workTotal = '0';
            foreach ($positionsByParent[$parent->getId()] ?? [] as $child) {
                $childMaterialTotal = $child->getMaterialTotal() ?? '0';
                $childWorkTotal = $child->getWorkTotal() ?? '0';
                if (!is_numeric($childMaterialTotal) || !is_numeric($childWorkTotal)) {
                    throw new \LogicException('Итоги дочерней позиции должны быть числами.');
                }
                $materialTotal = MoneyMath::add($materialTotal, $childMaterialTotal);
                $workTotal = MoneyMath::add($workTotal, $childWorkTotal);
            }
            $parent->updateGroupTotals($materialTotal, $workTotal);
            $parent = $parent->getParent();
        }
        $this->entityManager->flush();

        return new EstimatePositionResource(
            $position->getId(),
            $position->getVersion()->getId()->toRfc4122(),
            $position->getParent()?->getId(),
            $position->getSortOrder(),
            $position->getType()->value,
            $position->getExternalCode(),
            $position->getName(),
            $position->getUnit(),
            $position->getQuantity(),
            $position->getMaterialTotal(),
            $position->getWorkTotal(),
            $position->getTotal(),
            $position->getMaterialUnitPrice(),
            $position->getWorkUnitPrice(),
            $position->getNote(),
        );
    }
}
