<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\PermissionCode;

final class BackgroundTaskAccess
{
    public function canView(User $user, BackgroundTask $task): bool
    {
        return $task->getRequestedBy()?->getId()->equals($user->getId()) === true
            || $user->hasPermission(PermissionCode::BackgroundTaskViewAll->value);
    }
}
