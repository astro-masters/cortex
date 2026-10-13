<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Api\Dto\CustomerRequest;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteRequest;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteValueRequest;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;
use Cortex\Module\Project\Domain\Entity\CustomerRequisiteType;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class CustomerManager
{
    public function __construct(private CustomerRequisiteRepository $requisites, private EntityManagerInterface $entityManager)
    {
    }

    public function create(CustomerRequest $data, User $actor): Customer
    {
        $customer = new Customer(trim($data->title), $actor);
        $this->entityManager->persist($customer);
        $this->entityManager->flush();

        return $customer;
    }

    public function update(Customer $customer, CustomerRequest $data, User $actor): Customer
    {
        $customer->update(trim($data->title), $actor);
        $this->entityManager->flush();

        return $customer;
    }

    public function delete(Customer $customer, User $actor): void
    {
        $customer->delete($actor);
        $this->entityManager->flush();
    }

    public function addRequisite(Customer $customer, CustomerRequisiteRequest $data): CustomerRequisite
    {
        $type = CustomerRequisiteType::tryFrom($data->type);
        if ($type === null) {
            throw new ProjectException('Тип реквизита недопустим.', Response::HTTP_UNPROCESSABLE_ENTITY, 'customer_requisite_type_invalid');
        }
        if ($this->requisites->hasType($customer, $type)) {
            throw new ProjectException('Реквизит этого типа уже существует.', Response::HTTP_CONFLICT, 'customer_requisite_type_exists');
        }
        $requisite = new CustomerRequisite($customer, $type, $data->value);
        $this->entityManager->persist($requisite);
        $this->entityManager->flush();

        return $requisite;
    }

    public function updateRequisite(CustomerRequisite $requisite, CustomerRequisiteValueRequest $data): CustomerRequisite
    {
        $requisite->updateValue($data->value);
        $this->entityManager->flush();

        return $requisite;
    }

    public function deleteRequisite(CustomerRequisite $requisite): void
    {
        $this->entityManager->remove($requisite);
        $this->entityManager->flush();
    }
}
