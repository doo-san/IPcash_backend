<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Api\Concerns\RecordsPendingIntegration;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Support\AppConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

// Implémente le tag `pispi` de openapi.yaml. Un alias PI-SPI est généré par
// la plateforme de la BCEAO pour un compte tenu par un participant agréé :
// IPCash n'en fabrique jamais. Tant qu'aucun participant n'est connecté,
// chaque appel renvoie `INTEGRATION_PENDING` (CLAUDE.md règle 9).
class PispiController extends Controller
{
    use RecordsPendingIntegration;

    private const PIN_RULES = ['pin' => ['required', 'string', 'regex:/^[0-9]{6}$/']];

    // Les cinq motifs prévus par PI-SPI.
    private const CANCELLATION_REASONS = ['wrongRecipient', 'wrongAmount', 'duplicate', 'notDelivered', 'fraud'];

    public function alias(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function createAlias(Request $request): JsonResponse
    {
        $request->validate(['withPhoneNumber' => ['required', 'boolean']]);

        return $this->integrationPending();
    }

    public function deleteAlias(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function participants(): JsonResponse
    {
        return $this->integrationPending();
    }

    // Par alias, ou par établissement et numéro de compte (IBAN pour une
    // banque, autre numéro pour une microfinance ou un portefeuille) : jamais
    // les deux.
    public function resolveRecipient(Request $request): JsonResponse
    {
        $request->validate([
            'alias' => ['required_without:accountNumber', 'prohibits:participantId,accountNumber', 'string', 'max:36'],
            'participantId' => ['required_with:accountNumber', 'string', 'max:64'],
            'accountNumber' => ['required_with:participantId', 'string', 'max:34'],
            'accountType' => ['nullable', 'prohibits:alias', Rule::in(['iban', 'other'])],
        ]);

        return $this->integrationPending();
    }

    // Contacts du client qui ont un alias PI-SPI. Les numéros reçus ne sont
    // ni enregistrés ni journalisés : seule la réponse (numéro et
    // établissement, jamais le nom du titulaire) sort de cette méthode.
    public function lookupContacts(Request $request): JsonResponse
    {
        $request->validate([
            'phoneNumbers' => ['required', 'array', 'min:1', 'max:500'],
            'phoneNumbers.*' => ['string', 'regex:/^\+[1-9]\d{6,14}$/'],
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
        ] + self::PIN_RULES);

        /** @var Account $account */
        $account = $request->user();
        if (! $this->pinMatches($account, $data['pin'])) {
            return $this->invalidPin();
        }

        $this->recordPendingIntegrationAttempt(
            $account,
            TransactionType::PispiTransferOut,
            -(int) $data['amountXof'],
            $request->header('Idempotency-Key'),
            'PISPI',
            ['pispi_tx_id' => $data['reference'] ?? null],
        );

        return $this->integrationPending();
    }

    public function paymentRequests(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function createPaymentRequest(Request $request): JsonResponse
    {
        $request->validate($this->transferRules() + ['note' => ['nullable', 'string', 'max:140']]);

        return $this->integrationPending();
    }

    public function quotePaymentRequest(): JsonResponse
    {
        return $this->integrationPending();
    }

    // Sans participant, aucune demande n'existe : ni montant ni payé à tracer.
    public function acceptPaymentRequest(Request $request): JsonResponse
    {
        $data = $request->validate(self::PIN_RULES);
        if (! $this->pinMatches($request->user(), $data['pin'])) {
            return $this->invalidPin();
        }

        return $this->integrationPending();
    }

    public function declinePaymentRequest(): JsonResponse
    {
        return $this->integrationPending();
    }

    public function correction(Request $request, string $transactionId): JsonResponse
    {
        $this->ownTransaction($request, $transactionId, [
            TransactionType::PispiTransferIn,
            TransactionType::PispiTransferOut,
        ]);

        return $this->integrationPending();
    }

    // Retour spontané ou annulation acceptée : dans les deux cas la totalité du
    // montant reçu repart, donc code secret et trace dans le grand livre.
    public function returnFunds(Request $request, string $transactionId): JsonResponse
    {
        $data = $request->validate(self::PIN_RULES);

        /** @var Account $account */
        $account = $request->user();
        $received = $this->ownTransaction($request, $transactionId, [TransactionType::PispiTransferIn]);
        if (! $this->pinMatches($account, $data['pin'])) {
            return $this->invalidPin();
        }

        $this->recordPendingIntegrationAttempt(
            $account,
            TransactionType::PispiReturnOut,
            -$received->amount_xof,
            $request->header('Idempotency-Key'),
            'PISPI',
            ['note' => $received->reference],
        );

        return $this->integrationPending();
    }

    public function requestCancellation(Request $request, string $transactionId): JsonResponse
    {
        $request->validate(['reason' => ['required', Rule::in(self::CANCELLATION_REASONS)]]);
        $this->ownTransaction($request, $transactionId, [TransactionType::PispiTransferOut]);

        return $this->integrationPending();
    }

    public function declineCancellation(Request $request, string $transactionId): JsonResponse
    {
        $this->ownTransaction($request, $transactionId, [TransactionType::PispiTransferIn]);

        return $this->integrationPending();
    }

    /** @param array<int, TransactionType> $types */
    private function ownTransaction(Request $request, string $transactionId, array $types): Transaction
    {
        return $request->user()->transactions()
            ->whereIn('type', $types)
            ->where('status', TransactionStatus::Completed)
            ->findOrFail($transactionId);
    }

    private function pinMatches(Account $account, string $pin): bool
    {
        return $account->pin_hash !== null && Hash::check($pin, $account->pin_hash);
    }

    private function invalidPin(): JsonResponse
    {
        return response()->json(['code' => 'UNAUTHORIZED', 'message' => 'Code secret invalide.'], 401);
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
