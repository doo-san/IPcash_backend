<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Miroir du schéma `ExchangeRate` d'openapi.yaml — voir
// ForeignBalanceController::exchangeRates(). Même taux que celui utilisé
// pour de vrai par convertFromXof()/convertToXof() (ExchangeRate::rate_to_xof),
// et seule source des taux d'affichage côté app (montants montrés dans la
// devise choisie par le client) : aucun taux n'est codé en dur dans l'app.
class ExchangeRateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'currencyCode' => $this->currency_code,
            'name' => $this->name,
            'flag' => $this->flag,
            'rateToXof' => (float) $this->rate_to_xof,
            'isPeggedToXof' => $this->is_pegged_to_xof,
            // Date du dernier réglage du taux, affichée à côté d'un montant
            // converti pour que le client sache de quand il date.
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
