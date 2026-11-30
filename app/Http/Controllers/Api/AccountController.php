<?php

namespace App\Http\Controllers\Api;

use App\Enums\KycVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use App\Services\Accounts\AccountLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Implémente le tag `accounts` de openapi.yaml.
class AccountController extends Controller
{
    public function me(Request $request): AccountResource
    {
        return new AccountResource($request->user());
    }

    public function balance(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        return response()->json([
            'balanceXof' => $account->balance_xof,
            'currency' => 'XOF',
            'updatedAt' => $account->updated_at->toIso8601String(),
        ]);
    }

    public function limits(Request $request, AccountLimits $limits): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        return response()->json($this->limitsPayload($account, $limits));
    }

    // Le client demande le palier suivant ; un administrateur l'accorde ou
    // le refuse depuis le back-office (AccountActionsWidget).
    public function requestLimitUpgrade(Request $request, AccountLimits $limits): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        if ($account->kyc_status !== KycVerificationStatus::Verified) {
            return response()->json([
                'code' => 'KYC_REQUIRED',
                'message' => 'Vérification d\'identité requise pour cette opération.',
            ], 403);
        }
        if ($account->limit_tier >= AccountLimits::maxTier()) {
            return response()->json([
                'code' => 'LIMIT_TIER_MAX',
                'message' => 'Votre compte est déjà au plafond maximum.',
            ], 409);
        }
        if ($account->limit_upgrade_requested_tier !== null) {
            return response()->json($this->limitsPayload($account, $limits), 202);
        }

        $account->forceFill([
            'limit_upgrade_requested_tier' => $account->limit_tier + 1,
            'limit_upgrade_requested_at' => now(),
        ])->save();

        return response()->json($this->limitsPayload($account->fresh(), $limits), 202);
    }

    private function limitsPayload(Account $account, AccountLimits $limits): array
    {
        $nextTier = $account->limit_tier + 1;

        // `capXof` / `nextTierCapXof` : solde maximum (noms gardés pour les
        // versions de l'app déjà publiées) ; le cumul mensuel a ses propres
        // champs depuis que les deux plafonds sont distincts.
        return [
            'tier' => $account->limit_tier,
            'capXof' => $limits->holdingsCapXof($account),
            'monthlyCapXof' => $limits->monthlyCapXof($account),
            'holdingsXof' => $limits->holdingsXof($account),
            'monthlyVolumeXof' => $limits->monthlyVolumeXof($account),
            'nextTierCapXof' => AccountLimits::holdingsCaps()[$nextTier] ?? null,
            'nextTierMonthlyCapXof' => AccountLimits::monthlyCaps()[$nextTier] ?? null,
            'requestedTier' => $account->limit_upgrade_requested_tier,
        ];
    }
}
