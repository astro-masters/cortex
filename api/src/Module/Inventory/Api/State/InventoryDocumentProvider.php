<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentResourceFactory;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Cortex\Shared\Api\Response\PaginatedCollectionResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** @implements ProviderInterface<object> */
final readonly class InventoryDocumentProvider implements ProviderInterface
{
    public function __construct(private InventoryDocumentRepository $documents, private InventoryDocumentResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            if (!$request instanceof Request) {
                throw new \LogicException('Запрос коллекции документов недоступен.');
            }
            $page = max(1, (int)($context['filters']['page'] ?? 1));
            $size = min(100, max(1, (int)($context['filters']['itemsPerPage'] ?? 30)));
            $numberValue = $request->query->get('number', '');
            if (!is_string($numberValue)) {
                throw new BadRequestHttpException('Некорректный номер документа.');
            }
            $number = trim($numberValue);
            $status = $this->queryValue($request, 'status');
            $type = $this->queryValue($request, 'type');
            if (strlen($number) > 100) {
                throw new BadRequestHttpException('Номер документа слишком длинный.');
            }
            if ($status !== null && InventoryDocumentStatus::tryFrom($status) === null) {
                throw new BadRequestHttpException('Недопустимый статус документа.');
            }
            if ($type !== null && InventoryDocumentType::tryFrom($type) === null) {
                throw new BadRequestHttpException('Недопустимый тип документа.');
            }

            $items = array_map($this->resources->create(...), $this->documents->findPage($page, $size, $number ?: null, $status, $type));

            return new PaginatedCollectionResponse(
                $items,
                $page,
                $size,
                $this->documents->countFiltered($number ?: null, $status, $type)
            );
        }
        $id = $uriVariables['id'] ?? null;
        $document = is_string($id) && CatalogId::isValid($id) ? $this->documents->find($id) : null;
        if ($document === null) {
            return null;
        }
        $reversal = $this->documents->findByReversesDocument($document);

        return $this->resources->create($document, $reversal);
    }

    private function queryValue(Request $request, string $name): ?string
    {
        $value = $request->query->get($name);
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new BadRequestHttpException('Некорректный фильтр документов.');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
