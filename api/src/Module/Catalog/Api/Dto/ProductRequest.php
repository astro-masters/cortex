<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Dto;

use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final readonly class ProductRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите название товара.')]
        #[Assert\Length(max: 2000)]
        public string $title = '',
        #[Assert\NotBlank(message: 'Укажите единицу измерения.')]
        #[Assert\Regex('/^[1-9][0-9]{0,18}$/', message: 'Идентификатор единицы должен быть положительным bigint.')]
        public string $metricId = '',
        #[Assert\NotBlank(message: 'Укажите норму расхода.')]
        #[Assert\Regex('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/', message: 'Норма должна быть неотрицательным числом с точностью до 6 знаков.')]
        public string $metricRate = '',
    ) {
    }

    #[Assert\Callback]
    public function validateMetricIdRange(ExecutionContextInterface $context): void
    {
        if (preg_match('/^[1-9][0-9]{0,18}$/', $this->metricId) === 1 && !CatalogId::isValid($this->metricId)) {
            $context->buildViolation('Идентификатор единицы превышает диапазон PostgreSQL bigint.')
                ->atPath('metricId')
                ->addViolation();
        }
    }
}
