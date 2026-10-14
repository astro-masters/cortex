<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Cortex\Module\Project\Api\Dto\ContractRequest;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\ContractDocument;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

readonly class ContractManager
{
    public function __construct(
        private UserRepository $users,
        private CustomerRepository $customers,
        private ContractDocumentRepository $documents,
        private StoredFileService $files,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function create(ContractRequest $data, User $actor): Contract
    {
        $this->validateCoordinates($data);
        $contract = new Contract(
            trim($data->number),
            trim($data->address),
            $data->latitude,
            $data->longitude,
            $this->responsible($data->responsibleId, $actor),
            $actor,
            $this->customer($data->customerId),
            $this->description($data->description),
        );
        $this->entityManager->persist($contract);
        $this->entityManager->flush();

        return $contract;
    }

    private function validateCoordinates(ContractRequest $data): void
    {
        $latitude = $data->latitude;
        $longitude = $data->longitude;
        if (($latitude === null) !== ($longitude === null)) {
            throw new ProjectException('Укажите обе координаты или не указывайте ни одной.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_incomplete');
        }
        if ($latitude === null || $longitude === null) {
            return;
        }
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            throw new ProjectException('Координаты должны быть десятичными числами.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_invalid');
        }
        if (bccomp($latitude, '-90', 6) < 0 || bccomp($latitude, '90', 6) > 0) {
            throw new ProjectException('Широта должна быть от -90 до 90.', Response::HTTP_UNPROCESSABLE_ENTITY, 'latitude_out_of_range');
        }
        if (bccomp($longitude, '-180', 6) < 0 || bccomp($longitude, '180', 6) > 0) {
            throw new ProjectException('Долгота должна быть от -180 до 180.', Response::HTTP_UNPROCESSABLE_ENTITY, 'longitude_out_of_range');
        }
    }

    private function responsible(?string $id, User $actor): User
    {
        if ($id !== null) {
            return $this->users->findById($id)
                ?? throw new ProjectException('Ответственный не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'responsible_not_found');
        }

        if ($actor->hasRole('ROLE_ADMIN')) {
            return $actor;
        }

        return $this->users->findOldestActiveAdministrator()
            ?? throw new ProjectException('Активный администратор не найден.', Response::HTTP_CONFLICT, 'administrator_not_found');
    }

    private function customer(?string $id): Customer
    {
        return ($id === null ? null : $this->customers->findActive($id))
            ?? throw new ProjectException('Заказчик не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'customer_not_found');
    }

    private function description(?string $description): ?string
    {
        $description = $description === null ? null : trim($description);

        return $description === '' ? null : $description;
    }

    public function update(Contract $contract, ContractRequest $data, User $actor): Contract
    {
        $this->validateCoordinates($data);
        $contract->update(
            trim($data->number),
            trim($data->address),
            $data->latitude,
            $data->longitude,
            $data->responsibleId === null ? $contract->getResponsible() : $this->responsible($data->responsibleId, $actor),
            $actor,
            $this->customer($data->customerId),
            $this->description($data->description),
        );
        $this->entityManager->flush();

        return $contract;
    }

    public function delete(Contract $contract, User $actor): void
    {
        $contract->delete($actor);
        $this->entityManager->flush();
    }

    public function attachDocument(Contract $contract, string $fileId, User $actor): ContractDocument
    {
        if (!Uuid::isValid($fileId)) {
            throw new ProjectException('Идентификатор файла некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'file_id_invalid');
        }
        $id = Uuid::fromString($fileId);
        if ($this->documents->hasFile($contract, $id)) {
            throw new ProjectException('Файл уже прикреплён к договору.', Response::HTTP_CONFLICT, 'contract_document_exists');
        }
        $document = new ContractDocument($contract, $this->files->get($id), $actor);
        $this->entityManager->persist($document);
        $this->entityManager->flush();

        return $document;
    }

    public function detachDocument(ContractDocument $document): void
    {
        $this->entityManager->remove($document);
        $this->entityManager->flush();
    }
}
