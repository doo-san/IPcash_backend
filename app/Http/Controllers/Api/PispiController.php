<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionType;
use App\Http\Controllers\Api\Concerns\RecordsPendingIntegration;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\AppConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Implémente le tag `pispi` de openapi.yaml. Un alias PI-SPI est généré par
// la plateforme de la BCEAO pour un compte tenu par un participant agréé :
// IPCash n'en fabrique jamais. Tant qu'aucun participant n'est connecté,
// chaque appel renvoie `INTEGRATION_PENDING` (CLAUDE.md règle 9).
class PispiController extends Controller
{
    use RecordsPendingIntegration;

    public function alias(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function createAlias(Request $request): JsonResponse
    {
        $request->validate(['withPhoneNumber' => ['required', 'boolean']]);

        return $this->integrationPending();
    }

    public function participants(): JsonResponse
    {
        return $this->integrationPending();
    }

    // Par alias, ou par établissement et numéro de compte : jamais les deux.
    public function resolveRecipient(Request $request): JsonResponse
    {
        $request->validate([
            'alias' => ['required_without:accountNumber', 'prohibits:participantId,accountNumber', 'string', 'max:36'],
            'participantId' => ['required_with:accountNumber', 'string', 'max:64'],
            'accountNumber' => ['required_with:participantId', 'string', 'max:34'],
        ]);

        return $this->integrationPending();
    }

    public function quote(Request $request): JsonResponse
    {
        $request->validate($this->transferRules());

        return $this->integrationPending();
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate($this->transferRules() + [
            'reference' => ['nullable', 'string', 'max:25'],
            'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        /** @var Account $account */
        $account = $request->user();
        if ($account->pin_hash === null || ! Hash::check($data['pin'], $account->pin_hash)) {
            return response()->json(['code' => 'UNAUTHORIZED', 'message' => 'Code secret invalide.'], 401);
        }

        $this->recordPendingIntegrationAttempt(
            $account,
            TransactionType::PispiTransferOut,
            -(int) $data['amountXof'],
            $request->header('Idempotency-Key'),
            'PISPI',
            ['note' => $data['reference'] ?? null],
        );

        return $this->integrationPending();
    }

    /** @return array<string, array<int, string>> */
    private function transferRules(): array
    {
        return [
            'recipientToken' => ['required', 'string', 'max:255'],
            'amountXof' => ['required', 'integer', 'min:'.AppConfig::int('transfer_min_amount_xof')],
        ];
    }

    private function integrationPending(): JsonResponse
    {
        return response()->json([
            'code' => 'INTEGRATION_PENDING',
            'message' => 'Aucun participant PI-SPI n\'est encore connecté.',
        ], 400);
    }
}
