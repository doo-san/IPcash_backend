<?php

namespace App\Filament\Support;

use Illuminate\Support\Str;

// Titres de page en français correct : Filament met par défaut une majuscule
// à chaque mot (« Contrats D'assurance », « Kyc Documents »). Ici seule la
// première lettre l'est, et les libellés en milieu de phrase (« Afficher
// contrat d'assurance ») restent en minuscules.
trait FrenchResourceLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
