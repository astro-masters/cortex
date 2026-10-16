<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Enum;

enum EstimateImportRowType: string
{
    case Group = 'group';
    case Work = 'work';
    case Material = 'material';

    public static function fromMarker(string $marker): ?self
    {
        return match (trim($marker)) {
            'Г' => self::Group,
            'Р' => self::Work,
            'Х' => self::Material,
            default => null,
        };
    }
}
