<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Api\Dto\ContractRequest;
use Cortex\Module\Project\Api\Dto\ContractStatusRequest;
use Cortex\Module\Project\Api\Resource\ContractResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\ContractManager;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, ContractResource|null> */
final readonly class ContractProcessor implements ProcessorInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private ContractManager $manager,
        private ContractResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?ContractResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new ProjectException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof ContractRequest) {
                throw new \LogicException('Некорректные данные договора.');
            }

            return $this->resources->contract($this->manager->create($data, $actor));
        }

        $id = $uriVariables['id'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;
        if ($contract === null) {
            throw new ProjectException('Договор не найден.', Response::HTTP_NOT_FOUND, 'contract_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($contract, $actor);

            return null;
        }
        if ($operation instanceof Patch) {
            if (!$data instanceof ContractStatusRequest) {
                throw new \LogicException('Некорректный статус проекта.');
            }

            return $this->resources->contract($this->manager->changeStatus($contract, $data->status, $actor));
        }
        if (!$data instanceof ContractRequest) {
            throw new \LogicException('Некорректные данные договора.');
        }

        return $this->resources->contract($this->manager->update($contract, $data, $actor));
    }
}
