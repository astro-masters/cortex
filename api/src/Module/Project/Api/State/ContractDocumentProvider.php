<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Api\Resource\ContractDocumentResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class ContractDocumentProvider implements ProviderInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private ContractDocumentRepository $documents,
        private ContractResourceFactory $resources,
    ) {
    }

    /** @return list<ContractDocumentResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['contractId'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;
        if ($contract === null) {
            throw new ProjectException('Договор не найден.', Response::HTTP_NOT_FOUND, 'contract_not_found');
        }

        return array_map($this->resources->document(...), $this->documents->findByContract($contract));
    }
}
