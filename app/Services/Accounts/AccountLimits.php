<?php

namespace App\Services\Accounts;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\ExchangeRate;
use App\Support\AppConfig;
use Illuminate\Http\JsonResponse;

// Plafonds par palier (config/limits.php). Deux bornes, toutes deux égales au
// plafond du palier :
// - le solde détenu : compte principal, poches, cartes et sous-comptes en
//   devises convertis en XOF (les déplacements entre eux ne le changent pas) ;
// - le cumul du mois calendaire : entrées et sorties d'argent, hors
//   déplacements internes et conversions, opérations en attente comprises
//   pour qu'une rafale de demandes ne contourne pas la limite.
class AccountLimits
{
    public const LIMIT_EXCEEDED = 'LIMIT_EXCEEDED';

    public const RECIPIENT_LIMIT_EXCEEDED = 'RECIPIENT_LIMIT_EXCEEDED';

    private const INTERNAL_TYPES = [
        TransactionType::PocketTransferIn,
        TransactionType::PocketTransferOut,
        TransactionType::CardTopUp,
        TransactionType::CardWithdrawal,
        TransactionType::ForeignExchangeIn,
        TransactionType::ForeignExchangeOut,
        TransactionType::InsuranceRefund,
    ];

    /**
     * Plafond de chaque palier, réglé dans l'admin (défauts : config/limits.php),
     * jamais au-dessus du plafond légal BCEAO, même si une valeur hors bornes
     * a été enregistrée sans passer par le formulaire.
     *
     * @return array<int, int>
     */
    public static function tiers(): array
    {
        $legalMax = (int) config('limits.regulatory_max_holdings_xof');
        $tiers = [];
        foreach (array_keys(config('limits.tiers')) as $tier) {
            $tiers[$tier] = min(AppConfig::int("limit_tier_{$tier}_xof"), $legalMax);
        }

        return $tiers;
    }

    public static function maxTier(): int
    {
        return max(array_keys(self::tiers()));
    }

    public function capXof(Account $account): int
    {
        $tiers = self::tiers();

        return $tiers[$account->limit_tier] ?? $tiers[min(array_keys($tiers))];
    }

    public function holdingsXof(Account $account): int
    {
        $holdings = (int) $account->balance_xof
            + (int) $account->pockets()->sum('balance_xof')
            + (int) $account->cards()->sum('balance_xof')
            + (int) ($account->ephemeralCard?->balance_xof ?? 0);

        foreach ($account->foreignBalances()->where('amount_minor_units', '>', 0)->get() as $balance) {
            $rate = ExchangeRate::find($balance->currency_code);
            if ($rate !== null) {
                $holdings += (int) round(($balance->amount_minor_units / 100) * (float) $rate->rate_to_xof);
            }
        }

        return $holdings;
    }

    public function monthlyVolumeXof(Account $account): int
    {
        return (int) $account->transactions()
            ->whereIn('status', [TransactionStatus::Pending, TransactionStatus::Completed])
            ->whereNotIn('type', self::INTERNAL_TYPES)
            ->where('created_at', '>=', now()->startOfMonth())
            ->get(['amount_xof'])
            ->sum(fn ($transaction) => abs((int) $transaction->amount_xof));
    }

    /** Argent qui sort du compte (transfert, retrait, paiement…). */
    public function checkOutgoing(Account $account, int $amountXof): ?JsonResponse
    {
        if ($this->monthlyVolumeXof($account) + $amountXof > $this->capXof($account)) {
            return $this->refusal(self::LIMIT_EXCEEDED, 'Cette opération dépasse le plafond mensuel de votre compte.');
        }

        return null;
    }

    /** Argent qui entre sur le compte du client lui-même (dépôt, conversion). */
    public function checkIncoming(Account $account, int $amountXof): ?JsonResponse
    {
        $cap = $this->capXof($account);
        if ($this->holdingsXof($account) + $amountXof > $cap) {
            return $this->refusal(self::LIMIT_EXCEEDED, 'Ce montant ferait dépasser le solde maximum de votre compte.');
        }
        if ($this->monthlyVolumeXof($account) + $amountXof > $cap) {
            return $this->refusal(self::LIMIT_EXCEEDED, 'Cette opération dépasse le plafond mensuel de votre compte.');
        }

        return null;
    }

    /** Argent reçu d'un autre client : on ne révèle rien du compte destinataire. */
    public function checkRecipient(Account $recipient, int $amountXof): ?JsonResponse
    {
        $cap = $this->capXof($recipient);
        if ($this->holdingsXof($recipient) + $amountXof > $cap
            || $this->monthlyVolumeXof($recipient) + $amountXof > $cap) {
            return $this->refusal(self::RECIPIENT_LIMIT_EXCEEDED, 'Le destinataire ne peut pas recevoir ce montant pour le moment.');
        }

        return null;
    }

    private function refusal(string $code, string $message): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message], 422);
    }
}
