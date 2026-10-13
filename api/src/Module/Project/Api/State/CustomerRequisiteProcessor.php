<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteRequest;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteValueRequest;
use Cortex\Module\Project\Api\Resource\CustomerRequisiteResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\CustomerManager;
use Cortex\Module\Project\Application\Service\CustomerResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, CustomerRequisiteResource|null> */
final readonly class CustomerRequisiteProcessor implements ProcessorInterface
{
    public function __construct(
        private CustomerRepository $customers,
        private CustomerRequisiteRepository $requisites,
        private CustomerManager $manager,
        private CustomerResourceFactory $resources
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?CustomerRequisiteResource
    {
        $customerId = $uriVariables['customerId'] ?? null;
        $customer = is_string($customerId) ? $this->customers->findActive($customerId) : null;
        if ($customer === null) {
            throw new ProjectException('Заказчик не найден.', Response::HTTP_NOT_FOUND, 'customer_not_found');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof CustomerRequisiteRequest) {
                throw new \LogicException('Некорректные данные реквизита.');
            }

            return $this->resources->requisite($this->manager->addRequisite($customer, $data));
        }
        $id = $uriVariables['id'] ?? null;
        $requisite = is_string($id) ? $this->requisites->findByIdAndCustomer($id, $customer) : null;
        if ($requisite === null) {
            throw new ProjectException('Реквизит заказчика не найден.', Response::HTTP_NOT_FOUND, 'customer_requisite_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->deleteRequisite($requisite);

            return null;
        }
        if (!$data instanceof CustomerRequisiteValueRequest) {
            throw new \LogicException('Некорректные данные реквизита.');
        }

        return $this->resources->requisite($this->manager->updateRequisite($requisite, $data));
    }
}
