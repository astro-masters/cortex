<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EstimateImportIssueRepository::class)]
#[ORM\Table(name: 'estimate_import_issue')]
#[ORM\Index(name: 'idx_estimate_import_issue_import', columns: ['import_id', 'severity'])]
class EstimateImportIssue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EstimateImport::class)]
    #[ORM\JoinColumn(name: 'import_id', nullable: false, onDelete: 'CASCADE')]
    private EstimateImport $import;

    #[ORM\Column(name: 'excel_row', nullable: true)]
    private ?int $excelRow;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $columnName;

    #[ORM\Column(enumType: EstimateImportIssueSeverity::class)]
    private EstimateImportIssueSeverity $severity;

    #[ORM\Column(length: 100)]
    private string $code;

    /** @var array<string, scalar|null> */
    #[ORM\Column(type: 'json')]
    private array $parameters;

    /** @param array<string, scalar|null> $parameters */
    public function __construct(
        EstimateImport $import,
        ?int $excelRow,
        ?string $columnName,
        EstimateImportIssueSeverity $severity,
        string $code,
        array $parameters = []
    ) {
        $this->import = $import;
        $this->excelRow = $excelRow;
        $this->columnName = $columnName;
        $this->severity = $severity;
        $this->code = $code;
        $this->parameters = $parameters;
    }

    public function getId(): int
    {
        if ($this->id === null) {
            throw new \LogicException('Идентификатор замечания импорта доступен только после сохранения.');
        }

        return $this->id;
    }

    public function getImport(): EstimateImport
    {
        return $this->import;
    }

    public function setImport(EstimateImport $import): EstimateImportIssue
    {
        $this->import = $import;

        return $this;
    }

    public function getExcelRow(): ?int
    {
        return $this->excelRow;
    }

    public function setExcelRow(?int $excelRow): EstimateImportIssue
    {
        $this->excelRow = $excelRow;

        return $this;
    }

    public function getColumnName(): ?string
    {
        return $this->columnName;
    }

    public function setColumnName(?string $columnName): EstimateImportIssue
    {
        $this->columnName = $columnName;

        return $this;
    }

    public function getSeverity(): EstimateImportIssueSeverity
    {
        return $this->severity;
    }

    public function setSeverity(EstimateImportIssueSeverity $severity): EstimateImportIssue
    {
        $this->severity = $severity;

        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): EstimateImportIssue
    {
        $this->code = $code;

        return $this;
    }

    /** @return array<string, scalar|null> */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /** @param array<string, scalar|null> $parameters */
    public function setParameters(array $parameters): EstimateImportIssue
    {
        $this->parameters = $parameters;

        return $this;
    }


}
