<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ChatRole: string implements HasLabel
{
    case User = 'user';
    case Assistant = 'assistant';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::User => 'Client',
            self::Assistant => 'Assistant',
        };
    }
}
