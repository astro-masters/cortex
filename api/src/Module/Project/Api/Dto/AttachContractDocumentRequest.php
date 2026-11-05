<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AttachContractDocumentRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите файл.')]
        #[Assert\Uuid(message: 'Укажите корректный идентификатор файла.')]
        public string $fileId,
        #[Assert\Choice(choices: ['contract', 'estimate', 'act', 'invoice', 'other'], message: 'Категория документа недопустима.')]
        public string $category = 'other',
    ) {
    }
}
