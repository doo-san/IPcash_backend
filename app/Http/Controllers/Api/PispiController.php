<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Implémente le tag `pispi` de openapi.yaml. Un alias PI-SPI est généré par
// la plateforme de la BCEAO pour un compte tenu par un participant agréé :
// IPCash n'en fabrique jamais. Tant qu'aucun participant n'est connecté,
// chaque appel renvoie `INTEGRATION_PENDING` (CLAUDE.md règle 9).
class PispiController extends Controller
{
    public function alias(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function createAlias(Request $request): JsonResponse
    {
        $request->validate(['withPhoneNumber' => ['required', 'boolean']]);

        return $this->integrationPending();
    }

    private function integrationPending(): JsonResponse
    {
        return response()->json([
            'code' => 'INTEGRATION_PENDING',
            'message' => 'Aucun participant PI-SPI n\'est encore connecté.',
        ], 400);
    }
}
