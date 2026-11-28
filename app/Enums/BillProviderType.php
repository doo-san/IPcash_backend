<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Miroir de `BillProviderType` dans bill_provider.dart côté Flutter.
enum BillProviderType: string implements HasLabel
{
    case Senelec = 'senelec';
    case Woyofal = 'woyofal';
    case SenEau = 'senEau';
    case CanalPlus = 'canalPlus';
    case Rapido = 'rapido';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Senelec => 'Senelec',
            self::Woyofal => 'Woyofal',
            self::SenEau => 'Sen\'Eau',
            self::CanalPlus => 'Canal+',
            self::Rapido => 'Rapido',
        };
    }
}
