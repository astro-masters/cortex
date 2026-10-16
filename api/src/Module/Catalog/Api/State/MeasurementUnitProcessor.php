<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Api\Dto\MeasurementUnitRequest;
use Cortex\Module\Catalog\Api\Resource\MeasurementUnitResource;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Application\Service\MeasurementUnitManager;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, MeasurementUnitResource|null> */
final readonly class MeasurementUnitProcessor implements ProcessorInterface
{
    public function __construct(
        private MeasurementUnitRepository $units,
        private MeasurementUnitManager $manager,
        private CatalogResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?MeasurementUnitResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new CatalogException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof MeasurementUnitRequest) {
                throw new \LogicException('Некорректные данные единицы измерения.');
            }

            return $this->resources->unit($this->manager->create($data, $actor));
        }
        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        $unit = $id !== null ? $this->units->findActive($id) : null;
        if ($unit === null) {
            throw new CatalogException('Единица измерения не найдена.', Response::HTTP_NOT_FOUND, 'measurement_unit_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($unit, $actor);

            return null;
        }
        if (!$data instanceof MeasurementUnitRequest) {
            throw new \LogicException('Некорректные данные единицы измерения.');
        }

        return $this->resources->unit($this->manager->update($unit, $data, $actor));
    }
}
