<?php

declare(strict_types=1);

namespace Cortex\Shared\Application\Task;

interface TaskProgressReporterInterface
{
    /** @param array<string, scalar|null> $messageParameters */
    public function report(
        string $taskId,
        string $stage,
        int $current,
        ?int $total = null,
        ?string $unit = null,
        ?string $messageCode = null,
        array $messageParameters = [],
    ): void;

    /** @param array<string, scalar|null> $messageParameters */
    public function waitForConfirmation(
        string $taskId,
        string $stage,
        ?string $messageCode = null,
        array $messageParameters = [],
    ): void;
}
