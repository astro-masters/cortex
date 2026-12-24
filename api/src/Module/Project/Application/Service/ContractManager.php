<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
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
        $warehouses = $this->warehouseData($data);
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
        foreach ($warehouses as $warehouse) {
            $this->entityManager->persist(new Warehouse($warehouse['title'], null, $warehouse['address'], $warehouse['latitude'], $warehouse['longitude'], $actor, $contract));
        }
        $this->entityManager->flush();

        return $contract;
    }

    /** @return list<array{title: string, address: string, latitude: ?string, longitude: ?string}> */
    private function warehouseData(ContractRequest $data): array
    {
        $items = $data->warehouses ?? array_map(static fn (string $title): array => ['title' => $title], [
            'Основные материалы', 'Расходники', 'Инструменты',
        ]);
        if (!array_is_list($items) || count($items) !== 3) {
            throw new ProjectException('Укажите ровно три склада.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouses_invalid');
        }
        $result = [];
        $titles = [];
        foreach ($items as $item) {
            if (!is_array($item) || !is_string($item['title'] ?? null) || trim($item['title']) === '' || mb_strlen(trim($item['title'])) > 255) {
                throw new ProjectException('Укажите название каждого склада длиной до 255 символов.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_title_invalid');
            }
            $title = trim($item['title']);
            if (in_array($title, $titles, true)) {
                throw new ProjectException('Названия складов договора должны различаться.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_title_duplicate');
            }
            $titles[] = $title;
            $address = array_key_exists('address', $item) ? $item['address'] : $data->address;
            if (!is_string($address) || trim($address) === '' || mb_strlen(trim($address)) > 1000) {
                throw new ProjectException('Укажите адрес каждого склада длиной до 1000 символов.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_address_invalid');
            }
            $usesContractAddress = !array_key_exists('address', $item) || trim($address) === trim($data->address);
            $latitude = $usesContractAddress ? $data->latitude : null;
            $longitude = $usesContractAddress ? $data->longitude : null;
            if (array_key_exists('latitude', $item)) {
                $latitude = $item['latitude'];
            }
            if (array_key_exists('longitude', $item)) {
                $longitude = $item['longitude'];
            }
            if ($this->coordinateError($latitude, $longitude, true) !== null) {
                throw new ProjectException('Укажите корректные координаты склада.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_coordinates_invalid');
            }
            $result[] = ['title' => $title, 'address' => trim($address), 'latitude' => $latitude, 'longitude' => $longitude];
        }

        return $result;
    }

    private function validateCoordinates(ContractRequest $data): void
    {
        $latitude = $data->latitude;
        $longitude = $data->longitude;
        $error = $this->coordinateError($latitude, $longitude);
        if ($error === 'incomplete') {
            throw new ProjectException('Укажите обе координаты или не указывайте ни одной.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_incomplete');
        }
        if ($error === null) {
            return;
        }
        if ($error === 'invalid') {
            throw new ProjectException('Координаты должны быть десятичными числами.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_invalid');
        }
        if ($error === 'latitude') {
            throw new ProjectException('Широта должна быть от -90 до 90.', Response::HTTP_UNPROCESSABLE_ENTITY, 'latitude_out_of_range');
        }
        if ($error === 'longitude') {
            throw new ProjectException('Долгота должна быть от -180 до 180.', Response::HTTP_UNPROCESSABLE_ENTITY, 'longitude_out_of_range');
        }
    }

    private function coordinateError(mixed $latitude, mixed $longitude, bool $strictFormat = false): ?string
    {
        if (($latitude === null) !== ($longitude === null)) {
            return 'incomplete';
        }
        if ($latitude === null || $longitude === null) {
            return null;
        }
        if (!is_string($latitude) || !is_string($longitude)
            || !is_numeric($latitude) || !is_numeric($longitude)
            || ($strictFormat && (!preg_match('/^-?\d{1,3}(?:\.\d{1,6})?$/', $latitude)
                || !preg_match('/^-?\d{1,3}(?:\.\d{1,6})?$/', $longitude)))) {
            return 'invalid';
        }
        if (bccomp($latitude, '-90', 6) < 0 || bccomp($latitude, '90', 6) > 0) {
            return 'latitude';
        }
        if (bccomp($longitude, '-180', 6) < 0 || bccomp($longitude, '180', 6) > 0) {
            return 'longitude';
        }

        return null;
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
        $this->assertActive($contract);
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
        $this->assertActive($contract);
        $contract->delete($actor);
        $this->entityManager->flush();
    }

    public function changeStatus(Contract $contract, string $status, User $actor): Contract
    {
        if (!in_array($status, ['active', 'completed'], true)) {
            throw new ProjectException('Статус проекта недопустим.', Response::HTTP_UNPROCESSABLE_ENTITY, 'project_status_invalid');
        }
        if ($contract->getStatus() !== $status) {
            $contract->changeStatus($status, $actor);
            $this->entityManager->flush();
        }

        return $contract;
    }

    public function assertActive(Contract $contract): void
    {
        if ($contract->getStatus() === 'completed') {
            throw new ProjectException('Возобновите проект перед изменением.', Response::HTTP_CONFLICT, 'project_completed');
        }
    }

    public function attachDocument(Contract $contract, string $fileId, User $actor, string $category = 'other'): ContractDocument
    {
        $this->assertActive($contract);
        if (!Uuid::isValid($fileId)) {
            throw new ProjectException('Идентификатор файла некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'file_id_invalid');
        }
        $id = Uuid::fromString($fileId);
        if ($this->documents->hasFile($contract, $id)) {
            throw new ProjectException('Файл уже прикреплён к договору.', Response::HTTP_CONFLICT, 'contract_document_exists');
        }
        if (!in_array($category, ['contract', 'estimate', 'act', 'invoice', 'other'], true)) {
            throw new ProjectException('Категория документа недопустима.', Response::HTTP_UNPROCESSABLE_ENTITY, 'document_category_invalid');
        }
        $document = new ContractDocument($contract, $this->files->get($id), $actor, $category);
        $this->entityManager->persist($document);
        $this->entityManager->flush();

        return $document;
    }

    public function detachDocument(ContractDocument $document): void
    {
        $this->assertActive($document->getContract());
        $this->entityManager->remove($document);
        $this->entityManager->flush();
    }
}
