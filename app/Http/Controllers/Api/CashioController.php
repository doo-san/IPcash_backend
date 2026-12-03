<?php

namespace App\Http\Controllers\Api;

use App\Enums\FeeScope;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\InsufficientFundsException;
use App\Http\Controllers\Api\Concerns\HandlesIdempotency;
use App\Http\Controllers\Api\Concerns\LocksRowsForUpdate;
use App\Http\Controllers\Api\Concerns\RecordsPendingIntegration;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashio\AmountOnlyRequest;
use App\Http\Requests\Cashio\CashinRequest;
use App\Http\Requests\Cashio\CashioQuoteRequest;
use App\Http\Requests\Cashio\CashoutRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Account;
use App\Models\FeeRule;
use App\Models\MobileMoneyProvider;
use App\Models\PromoCode;
use App\Models\Transaction;
use App\Services\Accounts\AccountLimits;
use App\Services\OrangeMoney\OrangeMoneyClient;
use App\Services\OrangeMoney\OrangeMoneyWebhookToken;
use App\Services\Wave\WaveClient;
use App\Services\Wave\WavePayoutUncertainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

// Implémente le tag `cashio` de openapi.yaml (dépôt/retrait mobile money).
// Distinction importante (CLAUDE.md règle 9) : le dépôt/retrait *mobile
// money* est une opération purement interne au solde IPCash et peut
// simuler une réussite réaliste ; le dépôt par carte/virement bancaire ne
// le peut pas (aucun prestataire réel connecté) — voir `cashinCard`/
// `cashinBank`, qui renvoient toujours `INTEGRATION_PENDING`.
// Exception : Orange Money et Wave sont réellement branchés
// (`OrangeMoneyClient`, `WaveClient`, voir `cashinViaWebRedirect`) — pour
// ces prestataires précis, le dépôt suit le cycle pending→completed/failed
// normal au lieu d'être simulé. Wave a en plus un retrait réel
// (`cashoutViaWave`, API Payout) ; Orange Money n'a que le dépôt pour
// l'instant (pas de documentation de retrait fournie).
//
// Frais : les dépôts sont toujours gratuits (décision produit), quelle que
// soit la règle enregistrée dans l'admin — l'admin ne permet d'ailleurs plus
// d'en créer pour les dépôts (FeeRuleResource). Les retraits suivent la
// règle `cashOut` (FeeRule::computeFor, 0 sans règle active) : les frais
// s'ajoutent au montant débité, même logique que `totalXof` pour un
// transfert P2P.
//
// Code promo (PromoCode) : réduit les frais calculés ci-dessus ; sans frais
// à réduire (dépôt), il est vérifié mais pas consommé — champ
// `promoCode` existant côté app (`CashioSwitchFlowController`) mais
// jusqu'ici jamais transmis nulle part, table admin sans aucun effet
// (aucun endpoint dédié). Un code inconnu/expiré/épuisé renvoie une
// erreur explicite plutôt que d'être silencieusement ignoré.
class CashioController extends Controller
{
    // Les dépôts ne comportent aucun frais (décision produit).
    private const DEPOSIT_FEE_XOF = 0;

    use HandlesIdempotency;
    use LocksRowsForUpdate;
    use RecordsPendingIntegration;

    // Devis d'un dépôt ou d'un retrait, affiché avant la validation (règle
    // « les frais et le montant reçu sont visibles avant de confirmer ») :
    // mêmes frais (FeeRule), même remise promo et mêmes bornes d'opérateur
    // que cashin/cashout, sans rien créer ni consommer.
    // Dépôt : les frais sont retenus sur le montant versé.
    // Retrait : ils s'ajoutent au montant débité du compte.
    public function quote(CashioQuoteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $amountXof = (int) $data['amountXof'];
        $isCashIn = $data['direction'] === 'cashIn';

        if (! empty($data['providerId']) && ($violation = $this->providerLimitViolation($data['providerId'], $amountXof))) {
            return $violation;
        }

        $promo = $this->resolvePromoCode(
            $data['promoCode'] ?? null,
            $isCashIn ? self::DEPOSIT_FEE_XOF : FeeRule::computeFor(FeeScope::CashOut, $amountXof),
        );
        if ($promo instanceof JsonResponse) {
            return $promo;
        }
        [, $feeXof] = $promo;

        return response()->json([
            'direction' => $data['direction'],
            'amountXof' => $amountXof,
            'feeXof' => $feeXof,
            'debitedXof' => $isCashIn ? $amountXof : $amountXof + $feeXof,
            'receivedXof' => $isCashIn ? max(0, $amountXof - $feeXof) : $amountXof,
        ]);
    }

    public function cashin(CashinRequest $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $data = $request->validated();
        $idempotencyKey = $request->header('Idempotency-Key');
        $amountXof = (int) $data['amountXof'];
        if ($violation = $this->providerLimitViolation($data['providerId'], $amountXof)) {
            return $violation;
        }
        $feeXof = self::DEPOSIT_FEE_XOF;

        $promo = $this->resolvePromoCode($data['promoCode'] ?? null, $feeXof);
        if ($promo instanceof JsonResponse) {
            return $promo;
        }
        [$promoCode, $feeXof] = $promo;
        $creditedXof = max(0, $amountXof - $feeXof);

        $existing = $this->findIdempotentTransaction($account, $idempotencyKey, ['amount_xof' => $creditedXof]);
        if ($existing instanceof JsonResponse) {
            return $existing;
        }
        if ($existing) {
            return response()->json((new TransactionResource($existing))->resolve(), 202);
        }

        if ($refusal = app(AccountLimits::class)->checkIncoming($account, $creditedXof)) {
            return $refusal;
        }

        // Orange Money et Wave sont les seuls opérateurs mobile money
        // réellement branchés en dépôt (OrangeMoneyClient/OM Pay, WaveClient).
        // Tout autre cas n'est simulé qu'en développement (voir
        // simulationAllowed()) ; sinon « intégration en attente ».
        $provider = MobileMoneyProvider::find($data['providerId']);
        if ($provider?->isConfigured()) {
            if ($provider->isOrangeMoney()) {
                return $this->cashinViaWebRedirect(
                    $account, $creditedXof, $feeXof, $promoCode, $idempotencyKey,
                    fn (string $reference) => [
                        'paymentUrl' => (new OrangeMoneyClient($provider))->preparePayment(
                            amountXof: $creditedXof + $feeXof,
                            reference: $reference,
                            successUrl: $this->publicUrl('/orange-money/return?status=success'),
                            cancelUrl: $this->publicUrl('/orange-money/return?status=cancel'),
                            callbackUrl: $this->publicUrl('/api/webhooks/orange-money/'.OrangeMoneyWebhookToken::for($reference)),
                        ),
                        'providerReference' => null,
                    ],
                );
            }
            if ($provider->isWave()) {
                return $this->cashinViaWebRedirect(
                    $account, $creditedXof, $feeXof, $promoCode, $idempotencyKey,
                    function (string $reference) use ($provider, $creditedXof, $feeXof) {
                        $session = (new WaveClient($provider))->createCheckoutSession(
                            amountXof: $creditedXof + $feeXof,
                            reference: $reference,
                            // `ref` (pas fourni par Wave lui-même à la redirection) permet
                            // au filet de sécurité de /wave/return de retrouver la
                            // transaction sans dépendre du webhook (voir routes/web.php).
                            successUrl: $this->publicUrl('/wave/return?status=success&ref='.$reference),
                            errorUrl: $this->publicUrl('/wave/return?status=error&ref='.$reference),
                        );

                        return ['paymentUrl' => $session['launchUrl'], 'providerReference' => $session['sessionId']];
                    },
                );
            }
        }

        if (! $this->simulationAllowed()) {
            return $this->refuseUnintegratedProvider($account, TransactionType::CashIn, $creditedXof, $idempotencyKey, 'CASHIN');
        }

        $transaction = DB::transaction(function () use ($account, $creditedXof, $feeXof, $promoCode, $idempotencyKey) {
            $account->increment('balance_xof', $creditedXof);
            $promoCode?->increment('redemptions_count');

            return $account->transactions()->create([
                'type' => TransactionType::CashIn,
                'status' => 'completed',
                'amount_xof' => $creditedXof,
                'fee_xof' => $feeXof,
                'reference' => 'CASHIN-'.strtoupper(Str::random(10)),
                'idempotency_key' => $idempotencyKey,
            ]);
        });

        return response()->json((new TransactionResource($transaction))->resolve(), 202);
    }

    // Simulation d'un dépôt/retrait par un opérateur non branché :
    // uniquement si MOBILE_MONEY_SIMULATION est activé (dev local, tests),
    // et jamais en production — elle créditerait de l'argent sans paiement.
    private function simulationAllowed(): bool
    {
        return ! app()->isProduction() && (bool) config('services.mobile_money.simulate_unintegrated');
    }

    private function refuseUnintegratedProvider(Account $account, TransactionType $type, int $amountXof, ?string $idempotencyKey, string $prefix): JsonResponse
    {
        $this->recordPendingIntegrationAttempt($account, $type, $amountXof, $idempotencyKey, $prefix);

        return $this->integrationPending();
    }

    // Dépôt via un prestataire à redirection web réellement branché (OM
    // Pay, Wave Checkout...) : le solde n'est crédité qu'à la confirmation
    // du webhook correspondant (ou, pour Wave, du filet de sécurité posé
    // sur /wave/return — voir routes/web.php), jamais ici — contrairement
    // au cash-in interne ci-dessus, cette opération dépend d'un vrai tiers
    // (CLAUDE.md règle 3, trois états). `$preparePayment` reçoit la
    // référence de la transaction déjà créée et renvoie
    // `['paymentUrl' => ..., 'providerReference' => ...]` (la référence
    // prestataire — l'id de session Wave, notamment — sert à interroger
    // son statut plus tard ; `null` quand le prestataire n'en fournit pas),
    // ou lève n'importe quelle exception en cas d'échec côté prestataire.
    private function cashinViaWebRedirect(
        Account $account,
        int $creditedXof,
        int $feeXof,
        ?PromoCode $promoCode,
        ?string $idempotencyKey,
        \Closure $preparePayment,
    ): JsonResponse {
        $transaction = $account->transactions()->create([
            'type' => TransactionType::CashIn,
            'status' => 'pending',
            'amount_xof' => $creditedXof,
            'fee_xof' => $feeXof,
            'reference' => 'CASHIN-'.strtoupper(Str::random(10)),
            'idempotency_key' => $idempotencyKey,
        ]);

        try {
            ['paymentUrl' => $paymentUrl, 'providerReference' => $providerReference] = $preparePayment($transaction->reference);
        } catch (Throwable $e) {
            $transaction->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);

            return response()->json((new TransactionResource($transaction->fresh()))->resolve(), 202);
        }

        if ($providerReference !== null) {
            $transaction->update(['provider_reference' => $providerReference]);
        }

        $promoCode?->increment('redemptions_count');

        $json = (new TransactionResource($transaction))->resolve();
        $json['paymentUrl'] = $paymentUrl;

        return response()->json($json, 202);
    }

    public function cashinCard(AmountOnlyRequest $request): JsonResponse
    {
        return $this->pendingDeposit($request, 'CASHIN-CARD');
    }

    public function cashinBank(AmountOnlyRequest $request): JsonResponse
    {
        return $this->pendingDeposit($request, 'CASHIN-BANK');
    }

    public function cashinPaypal(AmountOnlyRequest $request): JsonResponse
    {
        return $this->pendingDeposit($request, 'CASHIN-PAYPAL');
    }

    // Dépôt carte / virement / PayPal : aucun prestataire branché. On
    // enregistre la tentative (Transaction `failed`, visible dans l'admin)
    // puis on renvoie `INTEGRATION_PENDING`.
    private function pendingDeposit(AmountOnlyRequest $request, string $referencePrefix): JsonResponse
    {
        $this->recordPendingIntegrationAttempt(
            $request->user(),
            TransactionType::CashIn,
            (int) $request->validated('amountXof'),
            $request->header('Idempotency-Key'),
            $referencePrefix,
        );

        return $this->integrationPending();
    }

    // Construit une URL absolue à partir d'`APP_URL` plutôt que via
    // `route()`/`url()` : sans proxy de confiance configuré (`TrustProxies`),
    // Laravel dérive le domaine racine de la requête entrante plutôt que
    // d'`APP_URL` — en dev, un appel direct sur l'IP locale ou même via le
    // tunnel Cloudflare (qui relaie en HTTP simple en interne) produisait
    // une URL locale que Wave/Orange rejettent (ils exigent du HTTPS
    // public). Ces URLs doivent toujours pointer vers l'adresse publique
    // configurée, jamais vers l'hôte de la requête qui nous a appelés.
    private function publicUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    // Applique les montants min/max saisis par l'admin sur la fiche de
    // l'opérateur (MobileMoneyProviderResource) : sans ça, ces champs
    // seraient purement décoratifs. Opérateur inconnu : pas de plafond.
    private function providerLimitViolation(string $providerId, int $amountXof): ?JsonResponse
    {
        $provider = MobileMoneyProvider::find($providerId);
        if ($provider === null) {
            return null;
        }

        if ($amountXof < $provider->min_amount_xof || $amountXof > $provider->max_amount_xof) {
            return response()->json([
                'code' => 'AMOUNT_OUT_OF_RANGE',
                'message' => sprintf(
                    'Le montant doit être compris entre %s et %s F pour %s.',
                    number_format($provider->min_amount_xof, 0, ',', ' '),
                    number_format($provider->max_amount_xof, 0, ',', ' '),
                    $provider->name,
                ),
            ], 422);
        }

        return null;
    }

    public function cashout(CashoutRequest $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $data = $request->validated();
        $idempotencyKey = $request->header('Idempotency-Key');
        $amountXof = (int) $data['amountXof'];
        if ($violation = $this->providerLimitViolation($data['providerId'], $amountXof)) {
            return $violation;
        }
        $feeXof = FeeRule::computeFor(FeeScope::CashOut, $amountXof);

        if ($account->pin_hash === null || ! Hash::check($data['pin'], $account->pin_hash)) {
            return response()->json(['code' => 'UNAUTHORIZED', 'message' => 'Code secret invalide.'], 401);
        }

        $promo = $this->resolvePromoCode($data['promoCode'] ?? null, $feeXof);
        if ($promo instanceof JsonResponse) {
            return $promo;
        }
        [$promoCode, $feeXof] = $promo;
        $totalXof = $amountXof + $feeXof;

        $existing = $this->findIdempotentTransaction($account, $idempotencyKey, ['amount_xof' => -$totalXof]);
        if ($existing instanceof JsonResponse) {
            return $existing;
        }
        if ($existing) {
            return response()->json((new TransactionResource($existing))->resolve(), 202);
        }

        if ($refusal = app(AccountLimits::class)->checkOutgoing($account, $totalXof)) {
            return $refusal;
        }

        // Wave est le seul opérateur mobile money avec un retrait réellement
        // branché (WaveClient::sendPayout). Tout autre cas n'est simulé
        // qu'en développement (voir simulationAllowed()) ; sinon
        // « intégration en attente » — jamais un débit sans paiement réel.
        $provider = MobileMoneyProvider::find($data['providerId']);
        $viaWave = $provider?->isWave() && $provider->isConfigured();
        if (! $viaWave && ! $this->simulationAllowed()) {
            return $this->refuseUnintegratedProvider($account, TransactionType::CashOut, -$totalXof, $idempotencyKey, 'CASHOUT');
        }

        // Pour Wave, le solde n'est débité qu'à la confirmation du paiement
        // (applyWavePayoutStatus, sous verrou) : ce contrôle rejette
        // seulement tout de suite une tentative vouée à l'échec.
        if ($account->balance_xof < $totalXof) {
            return response()->json(['code' => 'INSUFFICIENT_FUNDS', 'message' => 'Solde insuffisant pour effectuer cette opération.'], 402);
        }

        if ($viaWave) {
            return $this->cashoutViaWave($account, $provider, $amountXof, $feeXof, $totalXof, $promoCode, $idempotencyKey);
        }

        try {
            $transaction = DB::transaction(function () use ($account, $totalXof, $feeXof, $promoCode, $idempotencyKey) {
                $account = $this->lockForUpdate($account);
                if ($account->balance_xof < $totalXof) {
                    throw new InsufficientFundsException;
                }

                $account->decrement('balance_xof', $totalXof);
                $promoCode?->increment('redemptions_count');

                return $account->transactions()->create([
                    'type' => TransactionType::CashOut,
                    'status' => 'completed',
                    'amount_xof' => -$totalXof,
                    'fee_xof' => $feeXof,
                    'reference' => 'CASHOUT-'.strtoupper(Str::random(10)),
                    'idempotency_key' => $idempotencyKey,
                ]);
            });
        } catch (InsufficientFundsException) {
            return response()->json(['code' => 'INSUFFICIENT_FUNDS', 'message' => 'Solde insuffisant pour effectuer cette opération.'], 402);
        }

        return response()->json((new TransactionResource($transaction))->resolve(), 202);
    }

    // Retrait Wave réel : contrairement au dépôt (Checkout, redirection
    // web), `POST /v1/payout` déplace l'argent immédiatement — pas d'étape
    // de confirmation côté client, donc pas de `paymentUrl` ici. Le solde
    // n'est débité qu'après avoir la confirmation `succeeded` de Wave
    // (jamais avant, règle 3) ; `processing` (pas de webhook payout
    // documenté) laisse la transaction `pending`, avec l'id Wave dans
    // `provider_reference` pour que `wave:finalize-payouts` puisse la
    // relancer plus tard.
    private function cashoutViaWave(
        Account $account,
        MobileMoneyProvider $provider,
        int $amountXof,
        int $feeXof,
        int $totalXof,
        ?PromoCode $promoCode,
        ?string $idempotencyKey,
    ): JsonResponse {
        $transaction = $account->transactions()->create([
            'type' => TransactionType::CashOut,
            'status' => 'pending',
            'amount_xof' => -$totalXof,
            'fee_xof' => $feeXof,
            'reference' => 'CASHOUT-'.strtoupper(Str::random(10)),
            'idempotency_key' => $idempotencyKey,
        ]);

        try {
            $result = (new WaveClient($provider))->sendPayout(
                amountXof: $amountXof,
                mobile: $account->phone_number,
                idempotencyKey: $transaction->id,
            );
        } catch (WavePayoutUncertainException $e) {
            // Wave a peut-être payé : jamais « échoué » (règle 3). Reste
            // `pending`, sans débit, jusqu'au rapprochement manuel
            // (TransactionResource › Résoudre) — un rejeu avec la même clé
            // d'idempotence ne paierait pas deux fois.
            logger()->error('[wave] payout à l\'issue inconnue — rapprochement manuel requis', [
                'transaction_id' => $transaction->id,
                'reason' => $e->getMessage(),
            ]);

            return response()->json((new TransactionResource($transaction->fresh()))->resolve(), 202);
        } catch (Throwable $e) {
            $transaction->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);

            return response()->json((new TransactionResource($transaction->fresh()))->resolve(), 202);
        }

        $this->applyWavePayoutStatus($transaction, $account, $totalXof, $promoCode, $result['status'], $result['id']);

        return response()->json((new TransactionResource($transaction->fresh()))->resolve(), 202);
    }

    // Partagé avec `FinalizeWavePayouts` (relance sur un payout resté
    // `processing`) pour ne pas dupliquer la logique de transition d'état.
    public function applyWavePayoutStatus(
        Transaction $transaction,
        Account $account,
        int $totalXof,
        ?PromoCode $promoCode,
        string $waveStatus,
        string $payoutId,
    ): void {
        if ($waveStatus === 'succeeded') {
            // Wave a déjà réellement payé à ce stade (argent sorti pour de
            // vrai côté opérateur) : contrairement aux autres opérations,
            // on ne peut plus refuser le débit s'il s'avère insuffisant —
            // seulement le relever pour une réconciliation manuelle plutôt
            // que de planter silencieusement. `transitionFrom` empêche de
            // débiter deux fois le même paiement (ex. relance planifiée et
            // résolution manuelle au même moment).
            $applied = $transaction->transitionFrom(TransactionStatus::Pending, function (Transaction $transaction) use ($account, $totalXof, $promoCode) {
                $account = $this->lockForUpdate($account);

                // La contrainte `balance_xof >= 0` en base refuserait le
                // débit si le solde local est insuffisant à ce stade — un
                // cas qui ne doit jamais arriver en usage normal (vérifié
                // avant d'appeler Wave), mais qui reste possible si le
                // solde a bougé pendant l'appel réseau. On ne peut plus
                // annuler : Wave a déjà réellement payé. On évite donc
                // d'exécuter un décrément voué à l'échec (sur Postgres, une
                // requête rejetée invalide le reste de la transaction en
                // cours, y compris la mise à jour du statut ci-dessous) :
                // on contrôle en PHP avant, et on alerte pour une
                // réconciliation manuelle plutôt que de laisser échouer
                // silencieusement la mise à jour du statut.
                if ($account->balance_xof >= $totalXof) {
                    $account->decrement('balance_xof', $totalXof);
                } else {
                    logger()->error('[wave] payout confirmé mais solde local insuffisant pour le débit — réconciliation manuelle requise', [
                        'account_id' => $account->id,
                        'transaction_id' => $transaction->id,
                        'balance_xof' => $account->balance_xof,
                        'amount_xof' => $totalXof,
                    ]);
                }

                $promoCode?->increment('redemptions_count');
                $transaction->update(['status' => 'completed', 'provider_reference' => null]);
            });

            // Wave a payé, mais l'opération a été close autrement entre-temps
            // (ex. marquée en échec dans l'admin) : rien n'est débité ici.
            if (! $applied && $transaction->status !== TransactionStatus::Completed) {
                logger()->error('[wave] payout confirmé sur une opération déjà close — réconciliation manuelle requise', [
                    'transaction_id' => $transaction->id,
                    'status' => $transaction->status->value,
                ]);
            }

            return;
        }

        if ($waveStatus === 'failed' || $waveStatus === 'reversed') {
            $transaction->transitionFrom(TransactionStatus::Pending, fn (Transaction $transaction) => $transaction->update([
                'status' => 'failed',
                'failure_reason' => 'Le versement Wave a échoué.',
                'provider_reference' => null,
            ]));

            return;
        }

        // `processing` : on ne débite rien tant que ce n'est pas confirmé.
        $transaction->transitionFrom(
            TransactionStatus::Pending,
            fn (Transaction $transaction) => $transaction->update(['provider_reference' => $payoutId]),
        );
    }

    /**
     * Valide un code promo optionnel et applique sa remise aux frais déjà
     * calculés. `null` en entrée → aucun changement (chemin normal, code
     * promo non renseigné). Un code renseigné mais invalide/expiré/épuisé
     * renvoie une erreur explicite plutôt que d'être ignoré en silence.
     *
     * @return array{0: PromoCode|null, 1: int}|JsonResponse
     */
    private function resolvePromoCode(?string $code, int $feeXof): array|JsonResponse
    {
        if ($code === null || $code === '') {
            return [null, $feeXof];
        }

        $promo = PromoCode::find(Str::upper($code));
        if (! $promo || ! $promo->isValidNow()) {
            return response()->json(['code' => 'PROMO_CODE_INVALID', 'message' => 'Ce code promo est invalide ou n\'est plus utilisable.'], 400);
        }

        // Rien à réduire (dépôt gratuit, retrait sans frais) : le code reste
        // disponible pour une opération qui en a.
        if ($feeXof === 0) {
            return [null, 0];
        }

        $discount = $promo->discount_type === 'percent'
            ? intdiv($feeXof * $promo->discount_value, 10000)
            : $promo->discount_value;

        return [$promo, max(0, $feeXof - $discount)];
    }

    private function integrationPending(): JsonResponse
    {
        return response()->json([
            'code' => 'INTEGRATION_PENDING',
            'message' => 'Aucun prestataire réel n\'est encore connecté pour cette opération.',
        ], 400);
    }
}
