<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'dynamic_form_settings')]
// PostgreSQL возвращает условия частичных индексов в скобках; Doctrine сравнивает их текст.
#[ORM\UniqueConstraint(name: 'uniq_dynamic_form_settings_global', columns: ['code'], options: ['where' => '(user_identity IS NULL)'])]
#[ORM\UniqueConstraint(name: 'uniq_dynamic_form_settings_user', columns: ['code', 'user_identity'], options: ['where' => '(user_identity IS NOT NULL)'])]
class DynamicFormSettings
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 150)]
    private string $code;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $visibleFields = [];

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $sortFields = [];

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $userIdentity;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $options = [];

    /**
     * @param list<string> $visibleFields
     * @param list<string> $sortFields
     * @param array<string, mixed> $options
     */
    public function __construct(
        string $name,
        string $code,
        ?Uuid $userIdentity = null,
        array $visibleFields = [],
        array $sortFields = [],
        array $options = [],
    ) {
        $this->id = Uuid::v7();
        $this->name = $name;
        $this->code = $code;
        $this->userIdentity = $userIdentity;
        $this->visibleFields = $visibleFields;
        $this->sortFields = $sortFields;
        $this->options = $options;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    /** @return list<string> */
    public function getVisibleFields(): array
    {
        return $this->visibleFields;
    }

    /** @return list<string> */
    public function getSortFields(): array
    {
        return $this->sortFields;
    }

    public function getUserIdentity(): ?Uuid
    {
        return $this->userIdentity;
    }

    /** @return array<string, mixed> */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param list<string> $visibleFields
     * @param list<string> $sortFields
     * @param array<string, mixed> $options
     */
    public function configure(string $name, array $visibleFields, array $sortFields, array $options): void
    {
        $this->name = $name;
        $this->visibleFields = $visibleFields;
        $this->sortFields = $sortFields;
        $this->options = $options;
    }
}
