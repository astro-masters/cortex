<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_warehouse_zone')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_warehouse_zone_code', columns: ['code'])]
class WarehouseZone
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\Column(length: 100, unique: true)]
    private string $code;
    #[ORM\Column(length: 255)]
    private string $title;

    public function __construct(string $code, string $title)
    {
        $this->code = $code;
        $this->title = $title;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
