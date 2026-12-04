<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Réseaux de transport dont IPCash vend les billets. Les noms sont affichés
// en texte seulement : aucun logo tant qu'aucun accord ne l'autorise.
enum TransportOperator: string implements HasLabel
{
    case SunuBrt = 'sunuBrt';
    case Ter = 'ter';

    /**
     * Durée de validité d'un ticket après l'achat, en minutes (décision
     * produit : un ticket SunuBRT n'est valable qu'une heure). `null` : la
     * validité est celle que l'opérateur indique sur le billet.
     */
    public function ticketValidityMinutes(): ?int
    {
        return match ($this) {
            self::SunuBrt => 60,
            self::Ter => null,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::SunuBrt => 'SunuBRT',
            self::Ter => 'TER',
        };
    }
}
