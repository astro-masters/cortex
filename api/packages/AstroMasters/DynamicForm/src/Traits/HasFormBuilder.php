<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Traits;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormDefinition;
use AstroMasters\DynamicForm\Dto\DynamicFormResponse;
use AstroMasters\DynamicForm\Dto\DynamicFormSubmit;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HasFormBuilder
{
    abstract public function code(): string;

    abstract public function collectionUrl(): string;

    public function build(DynamicFormContext $context): DynamicFormResponse
    {
        if (!$context->isEdit) {
            return new DynamicFormResponse(
                code: $this->code(),
                mode: 'create',
                definition: $this->definition(),
                submit: new DynamicFormSubmit('POST', $this->collectionUrl()),
            );
        }

        if ($context->primaryKey === null) {
            throw new LogicException('Для редактирования формы требуется primary key.');
        }

        $entity = $this->findEntity($context->primaryKey);
        if ($entity === null) {
            throw new NotFoundHttpException($this->notFoundMessage());
        }

        return new DynamicFormResponse(
            code: $this->code(),
            mode: 'edit',
            definition: $this->definition(isEdit: true),
            submit: new DynamicFormSubmit('PATCH', $this->collectionUrl().'/'.$this->entityId($entity)),
            data: $this->formData($entity),
        );
    }

    abstract protected function definition(bool $isEdit = false): DynamicFormDefinition;

    abstract protected function findEntity(string|int $id): ?object;

    abstract protected function entityId(object $entity): string|int;

    /** @return array<string, mixed> */
    abstract protected function formData(object $entity): array;

    abstract protected function notFoundMessage(): string;
}
