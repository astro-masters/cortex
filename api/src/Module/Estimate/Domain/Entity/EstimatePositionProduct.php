<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'estimate_position_product')]
#[ORM\UniqueConstraint(name: 'uniq_estimate_position_product_position', columns: ['estimate_position_id'])]
#[ORM\Index(name: 'idx_estimate_position_product_product', columns: ['product_id'])]
class EstimatePositionProduct
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\OneToOne(targetEntity: EstimatePosition::class)]
    #[ORM\JoinColumn(name: 'estimate_position_id', nullable: false, onDelete: 'RESTRICT')]
    private EstimatePosition $position;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT')]
    private Product $product;

    public function __construct(EstimatePosition $position, Product $product)
    {
        if ($position->getType() !== EstimateImportRowType::Material) {
            throw new \InvalidArgumentException('Товар можно связать только со строкой материала.');
        }
        $this->position = $position;
        $this->product = $product;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getPosition(): EstimatePosition
    {
        return $this->position;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

}
