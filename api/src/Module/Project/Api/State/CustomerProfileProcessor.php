<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Api\Dto\CustomerProfileRequest;
use Cortex\Module\Project\Api\Resource\CustomerProfileResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\CustomerProfileFactory;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;
use Cortex\Module\Project\Domain\Entity\CustomerRequisiteType;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object, CustomerProfileResource> */
final readonly class CustomerProfileProcessor implements ProcessorInterface
{
    public function __construct(
        private CustomerRepository $customers,
        private CustomerRequisiteRepository $requisites,
        private CustomerProfileFactory $factory,
        private EntityManagerInterface $entityManager,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CustomerProfileResource
    {
        if (!$data instanceof CustomerProfileRequest) {
            throw new \LogicException('Некорректные данные заказчика.');
        }
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new ProjectException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        $id = $uriVariables['id'] ?? null;
        $customer = is_string($id) ? $this->customers->findActive($id) : null;
        if ($customer === null) {
            throw new ProjectException('Заказчик не найден.', Response::HTTP_NOT_FOUND, 'customer_not_found');
        }

        $this->entityManager->wrapInTransaction(function () use ($customer, $data, $actor): void {
            $customer->updateProfile(trim($data->title), self::clean($data->kpp), self::clean($data->legalAddress), self::clean($data->contactName), self::clean($data->phone), self::clean($data->email), $actor);
            $existing = [];
            foreach ($this->requisites->findByCustomer($customer) as $requisite) {
                $existing[$requisite->getType()->value] = $requisite;
            }
            $this->setRequisite($customer, CustomerRequisiteType::Inn, self::clean($data->inn), $existing);
            $this->setRequisite($customer, CustomerRequisiteType::Ogrn, self::clean($data->ogrn), $existing);
        });

        return $this->factory->make($customer);
    }

    private static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    /** @param array<string, CustomerRequisite> $existing */
    private function setRequisite(Customer $customer, CustomerRequisiteType $type, ?string $value, array $existing): void
    {
        $requisite = $existing[$type->value] ?? null;
        if ($value === null && $requisite !== null) {
            $this->entityManager->remove($requisite);
        } elseif ($value !== null && $requisite !== null) {
            $requisite->updateValue($value);
        } elseif ($value !== null) {
            $this->entityManager->persist(new CustomerRequisite($customer, $type, $value));
        }
    }
}
