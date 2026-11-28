<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Miroir exact de `KycVerificationStatus` dans api/openapi.yaml — ne pas
// faire dériver l'ordre/les valeurs sans mettre à jour le contrat.
enum KycVerificationStatus: string implements HasColor, HasLabel
{
    case NotStarted = 'notStarted';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Review = 'review';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::NotStarted => 'Non commencé',
            self::Pending => 'En attente',
            self::Verified => 'Vérifié',
            self::Rejected => 'Rejeté',
            self::Suspended => 'Suspendu',
            self::Review => 'À revoir (anomalie)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::NotStarted => 'gray',
            self::Pending => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
            self::Suspended => 'danger',
            self::Review => 'warning',
        };
    }
}
