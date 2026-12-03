<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Concerns\LogsAdminActivity;
use Closure;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Transaction extends Model
{
    use HasUuids, LogsAdminActivity;

    protected $attributes = [
        'status' => 'pending',
        'fee_xof' => 0,
    ];

    protected $fillable = [
        'account_id',
        'pocket_id',
        'card_id',
        'type',
        'status',
        'amount_xof',
        'fee_xof',
        'counterparty_name',
        'counterparty_phone_number',
        'note',
        'reference',
        'provider_reference',
        'pispi_end_to_end_id',
        'pispi_tx_id',
        'counterparty_participant_name',
        'counterparty_country_code',
        'idempotency_key',
        'failure_reason',
        'foreign_currency_code',
        'foreign_balance_after_minor_units',
        'main_balance_after_xof',
        'pocket_balance_after_xof',
        'pocket_name',
        'card_balance_after_xof',
        'card_last4',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'amount_xof' => 'integer',
            'fee_xof' => 'integer',
            'foreign_balance_after_minor_units' => 'integer',
            'main_balance_after_xof' => 'integer',
            'pocket_balance_after_xof' => 'integer',
            'card_balance_after_xof' => 'integer',
        ];
    }

    // Solde principal affiché au client dans le détail de l'opération. Fixé
    // une seule fois, quand l'opération devient `completed` : chaque appelant
    // modifie le solde juste avant. Relu en base, car le compte en mémoire
    // peut être périmé quand il n'a pas été verrouillé. Rien pour une opération
    // en devise seule (montant XOF nul), qui ne touche pas ce solde.
    protected static function booted(): void
    {
        static::saving(function (Transaction $transaction) {
            if ($transaction->status === TransactionStatus::Completed
                && $transaction->isDirty('status')
                && $transaction->main_balance_after_xof === null
                && $transaction->amount_xof !== 0) {
                $transaction->main_balance_after_xof = Account::whereKey($transaction->account_id)->value('balance_xof');
            }
        });
    }

    /**
     * Exécute `$apply` (mouvement du solde et nouveau statut, ensemble) sur
     * l'écriture relue sous verrou, seulement si elle est encore dans l'état
     * `$expected`. Seul passage autorisé pour changer l'état d'une opération
     * qui touche un solde : sans lui, deux confirmations simultanées (webhook
     * reçu deux fois, retour Wave, tâche planifiée, action admin) liraient
     * toutes deux `pending` et appliqueraient deux fois le montant.
     *
     * @param  Closure(Transaction): void  $apply
     * @return bool `false` si l'opération avait déjà changé d'état : rien n'est appliqué
     */
    public function transitionFrom(TransactionStatus $expected, Closure $apply): bool
    {
        $applied = DB::transaction(function () use ($expected, $apply) {
            $locked = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== $expected) {
                return false;
            }
            $apply($locked);

            return true;
        });
        $this->refresh();

        return $applied;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function pocket(): BelongsTo
    {
        return $this->belongsTo(Pocket::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
