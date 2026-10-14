<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Form;

use AstroMasters\DynamicForm\Definition\Field\StringFieldDefinition;
use AstroMasters\DynamicForm\Definition\FormDefinitionBuilder;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormDefinition;

final class CustomerRequisitesFormBuilder
{
    public function definition(): DynamicFormDefinition
    {
        return FormDefinitionBuilder::make([
            StringFieldDefinition::make('inn')->label('ИНН')->maxLength(1000),
            StringFieldDefinition::make('ogrn')->label('ОГРН / ОГРНИП')->maxLength(1000),
            StringFieldDefinition::make('bank')->label('Банк')->maxLength(1000),
            StringFieldDefinition::make('bik')->label('БИК')->maxLength(1000),
            StringFieldDefinition::make('settlement_account')->label('Расчётный счёт')->maxLength(1000),
            StringFieldDefinition::make('correspondent_account')->label('Корреспондентский счёт')->maxLength(1000),
        ])->build(new DynamicFormContext(false));
    }
}
