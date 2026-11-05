<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Api\Dto\AttachContractDocumentRequest;
use Cortex\Module\Project\Api\Resource\ContractDocumentResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\ContractManager;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, ContractDocumentResource|null> */
final readonly class ContractDocumentProcessor implements ProcessorInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private ContractDocumentRepository $documents,
        private ContractManager $manager,
        private ContractResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?ContractDocumentResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new ProjectException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        $contractId = $uriVariables['contractId'] ?? null;
        $contract = is_string($contractId) ? $this->contracts->findActive($contractId) : null;
        if ($contract === null) {
            throw new ProjectException('Договор не найден.', Response::HTTP_NOT_FOUND, 'contract_not_found');
        }
        if ($operation instanceof Delete) {
            $id = $uriVariables['id'] ?? null;
            $document = is_string($id) ? $this->documents->findByIdAndContract($id, $contract) : null;
            if ($document === null) {
                throw new ProjectException('Документ договора не найден.', Response::HTTP_NOT_FOUND, 'contract_document_not_found');
            }
            $this->manager->detachDocument($document);

            return null;
        }
        if (!$data instanceof AttachContractDocumentRequest) {
            throw new \LogicException('Некорректные данные документа договора.');
        }

        return $this->resources->document($this->manager->attachDocument($contract, $data->fileId, $actor, $data->category));
    }
}
