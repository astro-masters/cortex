<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Domain\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Cortex\Module\FileStorage\Infrastructure\Doctrine\StoredFileRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: StoredFileRepository::class)]
#[ORM\Table(name: 'file_storage_file')]
#[ORM\Index(name: 'idx_file_storage_checksum', columns: ['checksum_sha256'])]
class StoredFile
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'object_key', length: 255, unique: true)]
    private string $objectKey;

    #[ORM\Column(name: 'original_name', length: 255)]
    private string $originalName;

    #[ORM\Column(name: 'media_type', length: 255)]
    private string $mediaType;

    #[ORM\Column(type: Types::BIGINT)]
    private int $size;

    #[ORM\Column(name: 'checksum_sha256', length: 64)]
    private string $checksumSha256;

    #[ORM\Column(name: 'uploaded_by_id', type: 'uuid')]
    private Uuid $uploadedById;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        string $originalName,
        string $mediaType,
        int $size,
        string $checksumSha256,
        Uuid $uploadedById,
    ) {
        $this->id = Uuid::v7();
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->objectKey = sprintf(
            '%s/%s',
            $this->createdAt->format('Y/m/d'),
            $this->id->toRfc4122(),
        );
        $this->originalName = $originalName;
        $this->mediaType = $mediaType;
        $this->size = $size;
        $this->checksumSha256 = $checksumSha256;
        $this->uploadedById = $uploadedById;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getObjectKey(): string
    {
        return $this->objectKey;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getChecksumSha256(): string
    {
        return $this->checksumSha256;
    }

    public function getUploadedById(): Uuid
    {
        return $this->uploadedById;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
