<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\NoRFCWarningsValidation;
use InvalidArgumentException;

final readonly class EmailNormalizer
{
    public function __construct(private EmailValidator $validator)
    {
    }

    public function normalize(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (!$this->validator->isValid($email, new NoRFCWarningsValidation())) {
            throw new InvalidArgumentException('Указан некорректный email.');
        }

        return $email;
    }
}
