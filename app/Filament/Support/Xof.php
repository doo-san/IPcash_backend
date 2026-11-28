<?php

namespace App\Filament\Support;

// Montants XOF du back-office, toujours au même format : séparateur de
// milliers (espace insécable étroite, comme `Money.format()` côté app) et
// « F CFA » plutôt qu'un « F » seul, ambigu dans un produit qui détient
// aussi des sous-comptes en devises étrangères.
final class Xof
{
    public static function format(int $amount, bool $signed = false): string
    {
        $sign = $signed && $amount > 0 ? '+' : ($amount < 0 ? '−' : '');

        return $sign.number_format(abs($amount), 0, ',', "\u{202F}")."\u{00A0}F\u{00A0}CFA";
    }

    public static function count(int $value): string
    {
        return number_format($value, 0, ',', "\u{202F}");
    }

    // Pourcentage stocké en points de base (1 % = 100), au format français.
    public static function basisPoints(int $value): string
    {
        return rtrim(rtrim(number_format($value / 100, 2, ',', "\u{202F}"), '0'), ',')."\u{00A0}%";
    }
}
