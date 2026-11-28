<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Miroir de `InsuranceType` dans insurance_type.dart côté Flutter.
enum InsuranceType: string implements HasLabel
{
    case Auto = 'auto';
    case Moto = 'moto';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Auto => 'Auto',
            self::Moto => 'Moto',
        };
    }
}
