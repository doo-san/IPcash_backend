<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Miroir de `InsurancePolicyStatus` dans api/openapi.yaml. `pending` : payé,
// en attente de validation par un `super_admin` ; `active` : attestation
// émise ; `rejected` : refusé et remboursé.
enum InsurancePolicyStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Active => 'Actif',
            self::Rejected => 'Rejeté',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Rejected => 'danger',
        };
    }
}
