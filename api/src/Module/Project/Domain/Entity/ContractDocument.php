<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Domain\Entity;

use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: ContractDocumentRepository::class)]
#[ORM\Table(name: 'project_contract_document')]
#[ORM\UniqueConstraint(name: 'uniq_contract_document_file', columns: ['contract_id', 'file_id'])]
class ContractDocument
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', nullable: false, onDelete: 'RESTRICT')]
    private Contract $contract;

    #[ORM\ManyToOne(targetEntity: StoredFile::class)]
    #[ORM\JoinColumn(name: 'file_id', nullable: false, onDelete: 'RESTRICT')]
    private StoredFile $file;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'attached_by_id', nullable: false, onDelete: 'RESTRICT')]
    private User $attachedBy;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(length: 16, options: ['default' => 'other'])]
    private string $category = 'other';

    public function __construct(Contract $contract, StoredFile $file, User $actor, string $category = 'other')
    {
        $this->id = Uuid::v7();
        $this->contract = $contract;
        $this->file = $file;
        $this->attachedBy = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->category = $category;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getContract(): Contract
    {
        return $this->contract;
    }

    public function getFile(): StoredFile
    {
        return $this->file;
    }

    public function getAttachedBy(): User
    {
        return $this->attachedBy;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCategory(): string
    {
        return $this->category;
    }
}
