<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Domain\Entity;

enum CustomerRequisiteType: string
{
    case Title = 'title';
    case Inn = 'inn';
    case Ogrn = 'ogrn';
    case Bik = 'bik';
    case Bank = 'bank';
    case SettlementAccount = 'settlement_account';
    case CorrespondentAccount = 'correspondent_account';
}
