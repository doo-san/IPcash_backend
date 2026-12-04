<?php

namespace App\Http\Controllers\Api;

use App\Enums\FeeScope;
use App\Enums\TransactionType;
use App\Http\Controllers\Api\Concerns\RecordsPendingIntegration;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\FeeRule;
use App\Models\TransportFare;
use App\Models\TransportLine;
use App\Models\TransportStation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Implémente le tag `transport` de openapi.yaml : billets SunuBRT et TER.
// Lignes, gares et tarifs viennent du back-office (aucun tarif inventé) ; le
// prix est toujours calculé ici, jamais envoyé par l'app. Aucun opérateur
// n'est encore connecté (CLAUDE.md règle 9) : l'achat s'arrête sur
// `INTEGRATION_PENDING` après vérification du code secret et du solde, et
// aucun billet ni QR Code n'est jamais fabriqué.
class TransportController extends Controller
{
    use RecordsPendingIntegration;

    public function lines(): JsonResponse
    {
        $lines = TransportLine::query()
            ->where('is_active', true)
            ->with([
                'stations' => fn ($query) => $query->where('is_active', true),
                'fares' => fn ($query) => $query->where('is_active', true)->orderBy('id'),
            ])
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            // Une ligne sans deux gares ni tarif ne permet aucun achat.
            ->filter(fn (TransportLine $line) => $line->stations->count() >= 2 && $line->fares->isNotEmpty())
            ->values();

        return response()->json([
            'data' => $lines->map(fn (TransportLine $line) => [
                'id' => (string) $line->id,
                'operator' => $line->operator->value,
                'name' => $line->name,
                'notice' => $line->notice,
                'ticketValidityMinutes' => $line->operator->ticketValidityMinutes(),
                'stations' => $line->stations->map(fn (TransportStation $station) => [
                    'id' => (string) $station->id,
                    'name' => $station->name,
                    'zone' => $station->zone,
                ])->values(),
                'classes' => $line->fares
                    ->unique('ticket_class')
                    ->map(fn (TransportFare $fare) => [
                        'code' => $fare->ticket_class,
                        'label' => $fare->class_label,
                    ])->values(),
            ]),
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate($this->tripRules());
        $quote = $this->price($data);
        if ($quote instanceof JsonResponse) {
            return $quote;
        }

        return response()->json($quote);
    }

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->tripRules(),
            'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        /** @var Account $account */
        $account = $request->user();
        if ($account->pin_hash === null || ! Hash::check($data['pin'], $account->pin_hash)) {
            return response()->json(['code' => 'UNAUTHORIZED', 'message' => 'Code secret invalide.'], 401);
        }

        $quote = $this->price($data);
        if ($quote instanceof JsonResponse) {
            return $quote;
        }

        if ($quote['totalXof'] > $account->balance_xof) {
            return response()->json(['code' => 'INSUFFICIENT_FUNDS', 'message' => 'Solde insuffisant.'], 402);
        }

        $line = TransportLine::find($data['lineId']);
        $this->recordPendingIntegrationAttempt(
            $account,
            TransactionType::TransportTicket,
            -$quote['totalXof'],
            $request->header('Idempotency-Key'),
            'TRANSPORT',
            [
                'counterparty_name' => $line->operator->getLabel(),
                'note' => $line->name,
                'fee_xof' => $quote['feeXof'],
            ],
        );

        return $this->integrationPending();
    }

    public function tickets(): JsonResponse
    {
        return $this->integrationPending();
    }

    private function tripRules(): array
    {
        return [
            'lineId' => ['required', 'integer'],
            'fromStationId' => ['required', 'integer'],
            'toStationId' => ['required', 'integer', 'different:fromStationId'],
            'ticketClass' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * Prix d'un billet, lu dans le catalogue : tarif de la classe pour le
     * nombre de zones parcourues (gares de départ et d'arrivée comprises).
     *
     * @return array<string, int|string>|JsonResponse
     */
    private function price(array $data): array|JsonResponse
    {
        $line = TransportLine::where('is_active', true)->find($data['lineId']);
        $stations = $line?->stations()
            ->where('is_active', true)
            ->whereIn('id', [$data['fromStationId'], $data['toStationId']])
            ->get()
            ->keyBy('id');
        if ($line === null || $stations->count() !== 2) {
            return $this->unavailable('Trajet introuvable sur cette ligne.');
        }

        $zones = abs($stations[$data['toStationId']]->zone - $stations[$data['fromStationId']]->zone) + 1;
        $fare = $line->fares()
            ->where('is_active', true)
            ->where('ticket_class', $data['ticketClass'])
            ->where('zones', $zones)
            ->first();
        if ($fare === null) {
            return $this->unavailable('Aucun tarif pour ce trajet et cette classe.');
        }

        $fee = FeeRule::computeFor(FeeScope::Transport, $fare->price_xof);

        return [
            'lineId' => (string) $line->id,
            'fromStationId' => (string) $data['fromStationId'],
            'toStationId' => (string) $data['toStationId'],
            'ticketClass' => $fare->ticket_class,
            'zones' => $zones,
            'priceXof' => $fare->price_xof,
            'feeXof' => $fee,
            'totalXof' => $fare->price_xof + $fee,
        ];
    }

    private function unavailable(string $message): JsonResponse
    {
        return response()->json(['code' => 'TRIP_UNAVAILABLE', 'message' => $message], 422);
    }

    private function integrationPending(): JsonResponse
    {
        return response()->json([
            'code' => 'INTEGRATION_PENDING',
            'message' => 'Aucun opérateur de transport n\'est encore connecté.',
        ], 400);
    }
}
