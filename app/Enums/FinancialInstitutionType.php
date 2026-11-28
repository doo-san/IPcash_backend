<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FinancialInstitutionType: string implements HasLabel
{
    case Bank = 'bank';
    case Microfinance = 'microfinance';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Bank => 'Banque',
            self::Microfinance => 'Microfinance (IMF)',
        };
    }
}
