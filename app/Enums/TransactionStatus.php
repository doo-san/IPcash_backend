<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Trois états + reversed — un timeout côté client n'est JAMAIS traduit en
// `failed` ici (voir CLAUDE.md règle 3) : tant que le traitement n'est pas
// tranché, le statut reste `pending`.
enum TransactionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Reversed = 'reversed';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Completed => 'Confirmée',
            self::Failed => 'Échouée',
            self::Reversed => 'Inversée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Completed => 'success',
            self::Failed => 'danger',
            self::Reversed => 'gray',
        };
    }
}
