<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Services\Wave\WaveCheckoutFinalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionBalanceAfterTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $phone, int $balance): Account
    {
        $account = Account::create(['phone_number' => $phone]);
        $account->forceFill(['pin_hash' => bcrypt('123456'), 'kyc_status' => 'verified', 'balance_xof' => $balance])->save();

        return $account;
    }

    private function operation(Account $account, string $status, int $amountXof): Transaction
    {
        return $account->transactions()->create([
            'type' => TransactionType::CashIn,
            'status' => $status,
            'amount_xof' => $amountXof,
            'reference' => 'TEST-'.Str::random(10),
        ]);
    }

    public function test_a_transfer_gives_each_side_its_own_new_balance(): void
    {
        $sender = $this->account('+221771111111', 50000);
        $recipient = $this->account('+221772222222', 2000);

        $this->postJson('/api/transfers/p2p', [
            'recipientPhoneNumber' => '+221772222222',
            'amountXof' => 10000,
            'pin' => '123456',
        ], [
            'Authorization' => 'Bearer '.$sender->createToken('test')->plainTextToken,
            'Idempotency-Key' => (string) Str::uuid(),
        ])->assertStatus(202)->assertJsonPath('mainBalanceAfterXof', 40000);

        $this->assertSame(12000, $recipient->transactions()->sole()->main_balance_after_xof);
    }

    public function test_a_pending_deposit_has_no_new_balance_until_it_is_confirmed(): void
    {
        $account = $this->account('+221771111111', 1000);
        $deposit = $this->operation($account, 'pending', 5000);
        $this->assertNull($deposit->fresh()->main_balance_after_xof);

        (new WaveCheckoutFinalizer)->finalize($deposit, 'succeeded');

        $this->assertSame(6000, $deposit->fresh()->main_balance_after_xof);
    }

    public function test_a_failed_deposit_has_no_new_balance(): void
    {
        $deposit = $this->operation($this->account('+221771111111', 1000), 'pending', 5000);

        (new WaveCheckoutFinalizer)->finalize($deposit, 'cancelled');

        $this->assertNull($deposit->fresh()->main_balance_after_xof);
    }

    public function test_the_balance_is_read_from_the_database_not_from_a_stale_account(): void
    {
        $stale = $this->account('+221771111111', 1000);
        Account::whereKey($stale->id)->increment('balance_xof', 500);

        $stale->increment('balance_xof', 2000);

        $this->assertSame(3500, $this->operation($stale, 'completed', 2000)->main_balance_after_xof);
    }

    public function test_a_currency_only_operation_has_no_main_balance(): void
    {
        $this->assertNull($this->operation($this->account('+221771111111', 1000), 'completed', 0)->main_balance_after_xof);
    }

    public function test_an_older_operation_never_receives_a_balance_afterwards(): void
    {
        $account = $this->account('+221771111111', 1000);
        $old = $this->operation($account, 'completed', 1000);
        Transaction::whereKey($old->id)->update(['main_balance_after_xof' => null]);

        $old->fresh()->update(['note' => 'Corrigée']);

        $this->assertNull($old->fresh()->main_balance_after_xof);
    }
}
