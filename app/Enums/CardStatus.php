<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CardStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    // Gel réversible par le client lui-même depuis l'app.
    case Frozen = 'frozen';
    // Blocage administratif : le client ne peut pas le lever, seul le staff
    // le peut (voir CardController::unfreeze, CardResource / EditCard).
    case Blocked = 'blocked';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Frozen => 'Gelée par le client',
            self::Blocked => 'Bloquée par IPCash',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Frozen => 'warning',
            self::Blocked => 'danger',
        };
    }
}
