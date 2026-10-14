<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Project\Domain\Entity\Contract;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: EstimateRepository::class)]
#[ORM\Table(name: 'estimate')]
class Estimate
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\OneToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', unique: true, nullable: true, onDelete: 'RESTRICT')]
    private ?Contract $contract = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(string $name)
    {
        $this->id = Uuid::v7();
        $this->name = $name;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function assignTo(Contract $contract): void
    {
        if ($this->contract !== null && $this->contract !== $contract) {
            throw new \DomainException('Смету нельзя перенести в другой договор.');
        }

        $this->contract = $contract;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): Estimate
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
