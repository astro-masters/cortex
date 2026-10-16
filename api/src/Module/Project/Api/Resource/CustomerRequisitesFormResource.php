<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use AstroMasters\DynamicForm\Dto\DynamicFormDefinition;

final readonly class CustomerRequisitesFormResource
{
    /** @param array<string, string|null> $data
     * @param array<string, string> $savedRequisiteIdsByType
     */
    public function __construct(
        public string $code,
        public string $mode,
        public DynamicFormDefinition $definition,
        public array $data = [],
        public array $savedRequisiteIdsByType = [],
    ) {
    }
}
