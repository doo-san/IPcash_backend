<?php

namespace App\Services\Pispi;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Support\Xof;
use App\Models\Transaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

// Compare le relevé d'un participant au grand livre. Lecture seule : un écart
// se traite ensuite opération par opération, jamais automatiquement.
class PispiReconciliation
{
    public const MISSING_IN_LEDGER = 'Absente d\'IPCash';

    public const MISSING_IN_STATEMENT = 'Absente du relevé';

    public const AMOUNT = 'Montant différent';

    public const STATUS = 'Statut différent';

    /**
     * @param  array<int, array{endToEndId: string, amountXof: int, status: string}>  $statement
     * @return array{matched: int, differences: array<int, array{kind: string, reference: string, ipcash: string, statement: string, transactionId: string|null}>}
     */
    public function compare(array $statement, CarbonInterface $from, CarbonInterface $until): array
    {
        $ledger = $this->byEndToEndId(array_column($statement, 'endToEndId'));
        $matched = 0;
        $differences = [];

        foreach ($statement as $row) {
            $shown = Xof::format($row['amountXof']).', '.$row['status'];
            $candidates = $ledger->get($row['endToEndId'], collect());
            if ($candidates->isEmpty()) {
                $differences[] = $this->difference(self::MISSING_IN_LEDGER, $row['endToEndId'], null, $shown);

                continue;
            }

            // Un même identifiant peut porter plusieurs écritures (les deux
            // clients chez IPCash) : toutes doivent concorder.
            $isMatched = true;
            foreach ($candidates as $transaction) {
                $kind = match (true) {
                    abs($transaction->amount_xof) !== $row['amountXof'] => self::AMOUNT,
                    $transaction->status !== $this->expectedStatus($row['status']) => self::STATUS,
                    default => null,
                };
                if ($kind !== null) {
                    $isMatched = false;
                    $differences[] = $this->difference($kind, $row['endToEndId'], $transaction, $shown);
                }
            }
            $matched += $isMatched ? 1 : 0;
        }

        $known = array_fill_keys(array_column($statement, 'endToEndId'), true);
        Transaction::query()
            ->whereIn('type', TransactionType::pispi())
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $until->copy()->endOfDay()])
            // Un échec sans identifiant n'est jamais parti chez le participant.
            ->where(fn ($query) => $query
                ->where('status', '!=', TransactionStatus::Failed)
                ->orWhereNotNull('pispi_end_to_end_id'))
            ->orderBy('created_at')
            ->each(function (Transaction $transaction) use ($known, &$differences) {
                if (! isset($known[$transaction->pispi_end_to_end_id ?? ''])) {
                    $differences[] = $this->difference(
                        self::MISSING_IN_STATEMENT,
                        $transaction->pispi_end_to_end_id ?? $transaction->reference,
                        $transaction,
                        '—',
                    );
                }
            });

        return ['matched' => $matched, 'differences' => $differences];
    }

    /**
     * @param  array<int, string>  $ids
     * @return Collection<string, Collection<int, Transaction>>
     */
    private function byEndToEndId(array $ids): Collection
    {
        return collect($ids)->unique()->chunk(500)
            ->flatMap(fn (Collection $chunk) => Transaction::query()
                ->whereIn('type', TransactionType::pispi())
                ->whereIn('pispi_end_to_end_id', $chunk->values())
                ->get())
            ->groupBy('pispi_end_to_end_id');
    }

    // Seul `IRREVOCABLE` confirme une opération ; un délai n'est pas un échec.
    private function expectedStatus(string $status): TransactionStatus
    {
        return match ($status) {
            'IRREVOCABLE' => TransactionStatus::Completed,
            'REJETE', 'ANNULE' => TransactionStatus::Failed,
            default => TransactionStatus::Pending,
        };
    }

    /** @return array{kind: string, reference: string, ipcash: string, statement: string, transactionId: string|null} */
    private function difference(string $kind, string $reference, ?Transaction $transaction, string $statement): array
    {
        return [
            'kind' => $kind,
            'reference' => $reference,
            'ipcash' => $transaction === null
                ? '—'
                : Xof::format(abs($transaction->amount_xof)).', '.$transaction->status->getLabel(),
            'statement' => $statement,
            'transactionId' => $transaction?->id,
        ];
    }
}
