<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PermissionRepository::class)]
#[ORM\Table(name: 'identity_permission')]
class Permission
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100, unique: true)]
    private string $code;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 50)]
    private string $module;

    public function __construct(string $code, string $name, string $module)
    {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->name = $name;
        $this->module = $module;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getModule(): string
    {
        return $this->module;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }
}
