<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MobileMoneyFlow: string implements HasLabel
{
    case Redirect = 'redirect';
    case Ussd = 'ussd';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Redirect => 'Redirection',
            self::Ussd => 'USSD',
        };
    }
}
