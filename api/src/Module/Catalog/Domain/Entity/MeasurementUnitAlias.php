<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_measurement_unit_alias')]
#[ORM\UniqueConstraint(name: 'uniq_catalog_unit_alias', columns: ['normalized_alias'])]
class MeasurementUnitAlias
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: MeasurementUnit::class)]
    #[ORM\JoinColumn(name: 'unit_id', nullable: false, onDelete: 'RESTRICT')]
    private MeasurementUnit $unit;

    #[ORM\Column(name: 'normalized_alias', length: 100, unique: true)]
    private string $normalizedAlias;

    public function __construct(MeasurementUnit $unit, string $normalizedAlias)
    {
        $this->unit = $unit;
        $this->normalizedAlias = $normalizedAlias;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getUnit(): MeasurementUnit
    {
        return $this->unit;
    }

    public function getNormalizedAlias(): string
    {
        return $this->normalizedAlias;
    }
}
