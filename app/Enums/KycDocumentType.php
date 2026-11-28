<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum KycDocumentType: string implements HasLabel
{
    case NationalId = 'nationalId';
    case Passport = 'passport';
    case DriverLicense = 'driverLicense';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::NationalId => 'Carte d\'identité',
            self::Passport => 'Passeport',
            self::DriverLicense => 'Permis de conduire',
        };
    }
}
