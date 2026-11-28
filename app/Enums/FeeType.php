<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FeeType: string implements HasLabel
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => 'Pourcentage',
            self::Fixed => 'Montant fixe',
        };
    }
}
