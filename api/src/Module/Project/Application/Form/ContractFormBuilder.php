<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Form;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Definition\Field\StringFieldDefinition;
use AstroMasters\DynamicForm\Definition\Field\TextareaField;
use AstroMasters\DynamicForm\Definition\FormDefinitionBuilder;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormResponse;
use AstroMasters\DynamicForm\Dto\DynamicFormSubmit;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class ContractFormBuilder implements DynamicFormBuilderInterface
{
    public function __construct(private ContractRepository $contracts)
    {
    }

    public function code(): string
    {
        return 'project.contracts';
    }

    public function collectionUrl(): string
    {
        return '/contracts';
    }

    public function build(DynamicFormContext $context): DynamicFormResponse
    {
        $entity = $context->isEdit ? $this->findEntity($context->primaryKey) : null;

        return new DynamicFormResponse(
            code: $this->code(),
            mode: $context->isEdit ? 'edit' : 'create',
            definition: FormDefinitionBuilder::make([
                StringFieldDefinition::make('number')->label('Номер договора')->required()->maxLength(255),
                TextareaField::make('description')->label('Описание')->nullable()->maxLength(5000),
                StringFieldDefinition::make('address')->label('Адрес объекта')->required()->maxLength(1000),
            ])->build($context),
            submit: new DynamicFormSubmit($context->isEdit ? 'PUT' : 'POST', $this->collectionUrl().($entity ? '/'.$entity->getId()->toRfc4122() : '')),
            data: $entity === null ? [] : [
                'number' => $entity->getNumber(),
                'description' => $entity->getDescription(),
                'address' => $entity->getAddress(),
            ],
        );
    }

    private function findEntity(string|int|null $id): Contract
    {
        if (!is_string($id)) {
            throw new NotFoundHttpException('Договор не найден.');
        }

        return $this->contracts->findActive($id)
            ?? throw new NotFoundHttpException('Договор не найден.');
    }
}
