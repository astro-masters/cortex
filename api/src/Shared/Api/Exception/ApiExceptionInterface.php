<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\Exception;

interface ApiExceptionInterface
{
    public function getStatus(): int;

    public function getType(): string;
}
