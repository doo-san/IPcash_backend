<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\FeeRule;
use App\Models\MobileMoneyProvider;
use App\Models\PromoCode;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// Devis de dépôt et de retrait : les frais affichés avant la validation sont
// exactement ceux que cashin/cashout appliquent ensuite.
class CashioQuoteTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $kyc = 'verified', int $balance = 0): Account
    {
        $account = Account::create(['phone_number' => '+221771111111']);
        $account->pin_hash = bcrypt('123456');
        $account->kyc_status = $kyc;
        $account->balance_xof = $balance;
        $account->save();

        return $account;
    }

    private function headers(Account $account, bool $idempotent = false): array
    {
        return ['Authorization' => 'Bearer '.$account->createToken('test')->plainTextToken]
            + ($idempotent ? ['Idempotency-Key' => (string) Str::uuid()] : []);
    }

    public function test_a_deposit_quote_is_always_free(): void
    {
        FeeRule::create(['scope' => 'cashIn', 'type' => 'percent', 'value' => 100]); // 1 %, sans effet

        $this->postJson('/api/cashio/quote', ['direction' => 'cashIn', 'amountXof' => 5000], $this->headers($this->account()))
            ->assertOk()
            ->assertExactJson([
                'direction' => 'cashIn', 'amountXof' => 5000, 'feeXof' => 0,
                'debitedXof' => 5000, 'receivedXof' => 5000,
            ]);
    }

    public function test_a_withdrawal_quote_adds_the_fee_to_the_amount_debited(): void
    {
        FeeRule::create(['scope' => 'cashOut', 'type' => 'percent', 'value' => 200]); // 2 %

        $this->postJson('/api/cashio/quote', ['direction' => 'cashOut', 'amountXof' => 10000], $this->headers($this->account()))
            ->assertOk()
            ->assertJson(['feeXof' => 200, 'debitedXof' => 10200, 'receivedXof' => 10000]);
    }

    public function test_the_quoted_fee_is_the_fee_actually_charged(): void
    {
        FeeRule::create(['scope' => 'cashOut', 'type' => 'percent', 'value' => 150]);
        $account = $this->account(balance: 20000);

        $quote = $this->postJson('/api/cashio/quote', ['direction' => 'cashOut', 'amountXof' => 7000], $this->headers($account))->json();
        $this->postJson('/api/cashout', [
            'providerId' => 'orange-money', 'amountXof' => 7000, 'pin' => '123456',
        ], $this->headers($account, idempotent: true))->assertStatus(202);

        $this->assertSame(20000 - $quote['debitedXof'], $account->fresh()->balance_xof);
        $this->assertSame($quote['feeXof'], Transaction::sole()->fee_xof);
    }

    public function test_a_valid_promo_code_lowers_the_quoted_fee_without_being_used(): void
    {
        FeeRule::create(['scope' => 'cashOut', 'type' => 'fixed', 'value' => 300]);
        $promo = PromoCode::create([
            'code' => 'BIENVENUE', 'discount_type' => 'fixed', 'discount_value' => 100, 'is_active' => true,
        ]);

        $this->postJson('/api/cashio/quote', ['direction' => 'cashOut', 'amountXof' => 5000, 'promoCode' => 'bienvenue'], $this->headers($this->account()))
            ->assertOk()
            ->assertJson(['feeXof' => 200, 'debitedXof' => 5200]);

        $this->assertSame(0, (int) $promo->fresh()->redemptions_count);
    }

    public function test_an_invalid_promo_code_is_reported_before_confirmation(): void
    {
        $this->postJson('/api/cashio/quote', ['direction' => 'cashIn', 'amountXof' => 5000, 'promoCode' => 'INCONNU'], $this->headers($this->account()))
            ->assertStatus(400)
            ->assertJson(['code' => 'PROMO_CODE_INVALID']);
    }

    public function test_an_amount_outside_the_operator_range_is_reported(): void
    {
        $provider = MobileMoneyProvider::create([
            'name' => 'Mixx by Yas', 'min_amount_xof' => 100, 'max_amount_xof' => 1000,
            'flow' => 'ussd', 'country_dial_code' => '+221', 'currency_code' => 'XOF',
        ]);

        $this->postJson('/api/cashio/quote', ['direction' => 'cashIn', 'providerId' => $provider->id, 'amountXof' => 5000], $this->headers($this->account()))
            ->assertStatus(422)
            ->assertJson(['code' => 'AMOUNT_OUT_OF_RANGE']);
    }

    public function test_a_quote_moves_no_money_and_needs_a_verified_identity(): void
    {
        $this->postJson('/api/cashio/quote', ['direction' => 'cashIn', 'amountXof' => 5000], $this->headers($this->account('pending')))
            ->assertForbidden();

        $this->assertSame(0, Transaction::count());
    }
}
