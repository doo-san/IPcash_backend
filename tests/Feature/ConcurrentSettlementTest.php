<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Filament\Resources\TransactionResource;
use App\Http\Controllers\Api\CashioController;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\OrangeMoney\OrangeMoneyWebhookToken;
use App\Services\Wave\WaveCheckoutFinalizer;
use Filament\Actions\Action;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Deux traitements simultanés ont chacun lu l'opération avant que l'autre ne
// l'enregistre : deux instances en mémoire dans le même état reproduisent
// exactement cette situation. Le montant ne doit s'appliquer qu'une fois.
class ConcurrentSettlementTest extends TestCase
{
    use RefreshDatabase;

    private function account(int $balance): Account
    {
        $account = Account::create(['phone_number' => '+221771111111']);
        $account->forceFill(['balance_xof' => $balance])->save();

        return $account;
    }

    private function operation(Account $account, string $type, string $status, int $amountXof): Transaction
    {
        return $account->transactions()->create([
            'type' => $type,
            'status' => $status,
            'amount_xof' => $amountXof,
            'reference' => 'CASHIN-RACE01',
        ]);
    }

    private function runAdminAction(Action $action, Transaction $record, array $data): void
    {
        ($action->getActionFunction())($record, $data);
    }

    public function test_two_simultaneous_wave_confirmations_credit_once(): void
    {
        $account = $this->account(0);
        $webhook = $this->operation($account, 'cashIn', 'pending', 5000);
        $returnPage = $webhook->fresh();

        (new WaveCheckoutFinalizer)->finalize($webhook, 'succeeded');
        (new WaveCheckoutFinalizer)->finalize($returnPage, 'succeeded');

        $this->assertSame(5000, $account->fresh()->balance_xof);
        $this->assertSame(5000, $webhook->fresh()->main_balance_after_xof);
    }

    public function test_a_late_wave_failure_never_overwrites_a_credited_deposit(): void
    {
        $account = $this->account(0);
        $first = $this->operation($account, 'cashIn', 'pending', 5000);
        $late = $first->fresh();

        (new WaveCheckoutFinalizer)->finalize($first, 'succeeded');
        (new WaveCheckoutFinalizer)->finalize($late, 'cancelled');

        $this->assertSame(TransactionStatus::Completed, $first->fresh()->status);
        $this->assertNull($first->fresh()->failure_reason);
    }

    public function test_an_orange_money_confirmation_overtaken_by_another_credits_once(): void
    {
        $account = $this->account(0);
        $deposit = $this->operation($account, 'cashIn', 'pending', 5000);

        // L'autre confirmation passe juste après la première lecture du webhook.
        $overtaken = false;
        Transaction::retrieved(function () use (&$overtaken, $account, $deposit) {
            if ($overtaken) {
                return;
            }
            $overtaken = true;
            Account::whereKey($account->id)->increment('balance_xof', 5000);
            Transaction::whereKey($deposit->id)->update(['status' => 'completed']);
        });

        $this->postJson('/api/webhooks/orange-money/'.OrangeMoneyWebhookToken::for('CASHIN-RACE01'), [
            'reference' => 'CASHIN-RACE01', 'status' => 'SUCCESS',
        ])->assertOk();

        $this->assertTrue($overtaken);
        $this->assertSame(5000, $account->fresh()->balance_xof);
    }

    public function test_two_simultaneous_wave_payout_confirmations_debit_once(): void
    {
        $account = $this->account(10000);
        $first = $this->operation($account, 'cashOut', 'pending', -4000);
        $second = $first->fresh();

        foreach ([$first, $second] as $transaction) {
            (new CashioController)->applyWavePayoutStatus($transaction, $account, 4000, null, 'succeeded', 'pt-1');
        }

        $this->assertSame(6000, $account->fresh()->balance_xof);
    }

    public function test_a_payout_confirmed_after_being_marked_failed_is_reported(): void
    {
        $account = $this->account(10000);
        $payout = $this->operation($account, 'cashOut', 'pending', -4000);
        Transaction::whereKey($payout->id)->update(['status' => 'failed']);
        Log::spy();

        (new CashioController)->applyWavePayoutStatus($payout, $account, 4000, null, 'succeeded', 'pt-1');

        $this->assertSame(10000, $account->fresh()->balance_xof);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_an_admin_resolving_an_operation_already_confirmed_changes_nothing(): void
    {
        $this->actingAs(tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin'))));
        $account = $this->account(0);
        $webhook = $this->operation($account, 'cashIn', 'pending', 5000);
        $seenByAdmin = ['completed' => $webhook->fresh(), 'failed' => $webhook->fresh()];
        (new WaveCheckoutFinalizer)->finalize($webhook, 'succeeded');

        foreach ($seenByAdmin as $outcome => $record) {
            $this->runAdminAction(
                TransactionResource::resolveAction(Action::class),
                $record,
                ['outcome' => $outcome, 'reason' => 'Vérifié'],
            );
        }

        $this->assertSame(5000, $account->fresh()->balance_xof);
        $this->assertSame(TransactionStatus::Completed, $webhook->fresh()->status);
    }

    public function test_two_simultaneous_reversals_refund_once(): void
    {
        $this->actingAs(tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin'))));
        $account = $this->account(0);
        $first = $this->operation($account, 'cashOut', 'completed', -4000);
        $second = $first->fresh();

        foreach ([$first, $second] as $record) {
            $this->runAdminAction(TransactionResource::reverseAction(Action::class), $record, ['reason' => 'Litige']);
        }

        $this->assertSame(4000, $account->fresh()->balance_xof);
    }
}
