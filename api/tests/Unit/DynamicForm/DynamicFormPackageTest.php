<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\DynamicForm;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Definition\Field\TextField;
use AstroMasters\DynamicForm\Definition\FormDefinitionBuilder;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormDefinition;
use AstroMasters\DynamicForm\Registry\DynamicFormRegistry;
use AstroMasters\DynamicForm\Traits\HasFormBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DynamicFormPackageTest extends TestCase
{
    public function testFieldClonesKeepIndependentValidationMessages(): void
    {
        $baseField = TextField::make('name')->label('Имя');
        $requiredField = $baseField->required()->minLength(2);

        $base = FormDefinitionBuilder::make([$baseField])->build(new DynamicFormContext(false));
        $required = FormDefinitionBuilder::make([$requiredField])->build(new DynamicFormContext(false));

        self::assertArrayNotHasKey('required', $base->schema);
        self::assertArrayNotHasKey('validationMessages', $base->ui['fields'][0]);
        self::assertSame(['name'], $required->schema['required']);
        self::assertArrayHasKey('required', $required->ui['fields'][0]['validationMessages']);
        self::assertArrayHasKey('minLength', $required->ui['fields'][0]['validationMessages']);
    }

    public function testRegistryFindsBuilderAndEditSupportsUuidIdentifier(): void
    {
        $builder = new class implements DynamicFormBuilderInterface {
            use HasFormBuilder;

            public function code(): string
            {
                return 'example';
            }

            public function collectionUrl(): string
            {
                return '/examples';
            }

            protected function definition(bool $isEdit = false): DynamicFormDefinition
            {
                return FormDefinitionBuilder::make([TextField::make('name')])
                    ->build(new DynamicFormContext($isEdit));
            }

            protected function findEntity(string|int $id): ?object
            {
                return $id === 'entity-uuid' ? new DynamicFormTestEntity($id, 'Пример') : null;
            }

            protected function entityId(object $entity): string
            {
                if (!$entity instanceof DynamicFormTestEntity) {
                    throw new InvalidArgumentException('Неверный тип записи.');
                }

                return $entity->id;
            }

            protected function formData(object $entity): array
            {
                if (!$entity instanceof DynamicFormTestEntity) {
                    throw new InvalidArgumentException('Неверный тип записи.');
                }

                return ['name' => $entity->name];
            }

            protected function notFoundMessage(): string
            {
                return 'Запись не найдена.';
            }
        };

        $registry = new DynamicFormRegistry([$builder]);
        $form = $registry->get('example')->build(new DynamicFormContext(true, 'entity-uuid'));

        self::assertSame('edit', $form->mode);
        self::assertSame('PATCH', $form->submit->method);
        self::assertSame('/examples/entity-uuid', $form->submit->url);
        self::assertSame(['name' => 'Пример'], $form->data);
    }
}

final readonly class DynamicFormTestEntity
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
