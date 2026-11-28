<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Miroir de `_EsimScope` dans esim_plan_screen.dart côté Flutter.
enum EsimScope: string implements HasLabel
{
    case Local = 'local';
    case Regional = 'regional';
    case Global = 'global';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Local => 'Local',
            self::Regional => 'Régional',
            self::Global => 'Mondial',
        };
    }
}
