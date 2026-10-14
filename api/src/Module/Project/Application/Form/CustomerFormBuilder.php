<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Form;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Definition\Field\StringFieldDefinition;
use AstroMasters\DynamicForm\Definition\FormDefinitionBuilder;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormResponse;
use AstroMasters\DynamicForm\Dto\DynamicFormSubmit;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class CustomerFormBuilder implements DynamicFormBuilderInterface
{
    public function __construct(private CustomerRepository $customers)
    {
    }

    public function code(): string
    {
        return 'project.customers';
    }

    public function collectionUrl(): string
    {
        return '/customers';
    }

    public function build(DynamicFormContext $context): DynamicFormResponse
    {
        $entity = $context->isEdit ? $this->findEntity($context->primaryKey) : null;

        return new DynamicFormResponse(
            code: $this->code(),
            mode: $context->isEdit ? 'edit' : 'create',
            definition: FormDefinitionBuilder::make([
                StringFieldDefinition::make('title')->label('Название заказчика')->required()->maxLength(255),
            ])->build($context),
            submit: new DynamicFormSubmit($context->isEdit ? 'PUT' : 'POST', $this->collectionUrl().($entity ? '/'.$entity->getId()->toRfc4122() : '')),
            data: $entity === null ? [] : ['title' => $entity->getTitle()],
        );
    }

    private function findEntity(string|int|null $id): Customer
    {
        if (!is_string($id)) {
            throw new NotFoundHttpException('Заказчик не найден.');
        }

        return $this->customers->findActive($id)
            ?? throw new NotFoundHttpException('Заказчик не найден.');
    }
}
