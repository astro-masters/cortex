<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Form;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Definition\Field\MultiselectField;
use AstroMasters\DynamicForm\Definition\Field\StringFieldDefinition;
use AstroMasters\DynamicForm\Definition\FormDefinitionBuilder;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormResponse;
use AstroMasters\DynamicForm\Dto\DynamicFormSubmit;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;

final readonly class ResponsibleUserFormBuilder implements DynamicFormBuilderInterface
{
    public function __construct(private RoleRepository $roles)
    {
    }

    public function code(): string
    {
        return 'identity.responsible_users';
    }

    public function collectionUrl(): string
    {
        return '/users';
    }

    public function build(DynamicFormContext $context): DynamicFormResponse
    {
        $roleItems = [];
        foreach ($this->roles->findAllWithPermissions() as $role) {
            $roleItems[] = ['id' => $role->getCode(), 'title' => $role->getName(), 'code' => $role->getCode()];
        }

        return new DynamicFormResponse(
            code: $this->code(),
            mode: 'create',
            definition: FormDefinitionBuilder::make([
                StringFieldDefinition::make('fio')->label('ФИО')->required()->maxLength(255),
                StringFieldDefinition::make('email')->label('Email')->required()->format('email')->maxLength(254),
                StringFieldDefinition::make('phone')->label('Телефон')->required()->maxLength(32),
                StringFieldDefinition::make('workPosition')->label('Должность')->required()->maxLength(255),
                MultiselectField::make('roles')->label('Роли')->required()->items($roleItems),
            ])->build($context),
            submit: new DynamicFormSubmit('POST', $this->collectionUrl()),
        );
    }
}
