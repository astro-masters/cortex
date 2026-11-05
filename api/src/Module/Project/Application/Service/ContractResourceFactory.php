<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\Project\Api\Resource\ContractDocumentResource;
use Cortex\Module\Project\Api\Resource\ContractResource;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\ContractDocument;

class ContractResourceFactory
{
    public function contract(Contract $contract): ContractResource
    {
        return new ContractResource(
            $contract->getId()->toRfc4122(),
            $contract->getNumber(),
            $contract->getCustomer()->getId()->toRfc4122(),
            $contract->getCustomer()->getTitle(),
            $contract->getAddress(),
            $contract->getLatitude(),
            $contract->getLongitude(),
            $contract->getResponsible()->getId()->toRfc4122(),
            $contract->getResponsible()->getFio(),
            $contract->getCreatedAt()->format(DATE_ATOM),
            $contract->getUpdatedAt()->format(DATE_ATOM),
            $contract->getUserCreated()->getId()->toRfc4122(),
            $contract->getUserUpdated()->getId()->toRfc4122(),
            $contract->getDescription(),
            $contract->getStatus(),
            $contract->getCompletedAt()?->format(DATE_ATOM),
        );
    }

    public function document(ContractDocument $document): ContractDocumentResource
    {
        return new ContractDocumentResource(
            $document->getId()->toRfc4122(),
            $document->getContract()->getId()->toRfc4122(),
            $document->getFile()->getId()->toRfc4122(),
            $document->getFile()->getOriginalName(),
            $document->getFile()->getMediaType(),
            $document->getCreatedAt()->format(DATE_ATOM),
            $document->getAttachedBy()->getId()->toRfc4122(),
            $document->getAttachedBy()->getFio(),
            $document->getCategory(),
            $document->getFile()->getSize(),
        );
    }
}
