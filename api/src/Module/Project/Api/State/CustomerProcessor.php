<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Api\Dto\CustomerRequest;
use Cortex\Module\Project\Api\Resource\CustomerResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\CustomerManager;
use Cortex\Module\Project\Application\Service\CustomerResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, CustomerResource|null> */
final readonly class CustomerProcessor implements ProcessorInterface
{
    public function __construct(
        private CustomerRepository $customers,
        private CustomerManager $manager,
        private CustomerResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?CustomerResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new ProjectException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof CustomerRequest) {
                throw new \LogicException('Некорректные данные заказчика.');
            }

            return $this->resources->customer($this->manager->create($data, $actor));
        }
        $id = $uriVariables['id'] ?? null;
        $customer = is_string($id) ? $this->customers->findActive($id) : null;
        if ($customer === null) {
            throw new ProjectException('Заказчик не найден.', Response::HTTP_NOT_FOUND, 'customer_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($customer, $actor);

            return null;
        }
        if (!$data instanceof CustomerRequest) {
            throw new \LogicException('Некорректные данные заказчика.');
        }

        return $this->resources->customer($this->manager->update($customer, $data, $actor));
    }
}
