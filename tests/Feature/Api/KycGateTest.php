<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Le serveur refuse lui-même toute opération qui déplace de l'argent tant
// que l'identité n'est pas vérifiée, quel que soit le client qui appelle.
class KycGateTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $kycStatus): Account
    {
        $account = Account::create(['phone_number' => '+2217716'.random_int(10000, 99999)]);
        $account->pin_hash = bcrypt('123456');
        $account->kyc_status = $kycStatus;
        $account->balance_xof = 100000;
        $account->save();

        return $account;
    }

    private function headers(Account $account): array
    {
        return [
            'Authorization' => 'Bearer '.$account->createToken('test')->plainTextToken,
            'Idempotency-Key' => (string) Str::uuid(),
        ];
    }

    public static function moneyRoutes(): array
    {
        return [
            'dépôt' => ['/api/cashin', ['providerId' => 'wave', 'amountXof' => 1000, 'phoneNumber' => '+221771234567']],
            'retrait' => ['/api/cashout', ['providerId' => 'wave', 'amountXof' => 1000, 'phoneNumber' => '+221771234567', 'pin' => '123456']],
            'poche' => ['/api/pockets/00000000-0000-0000-0000-000000000000/transfer-in', ['amountXof' => 1000]],
            'crédit' => ['/api/credit/purchase', ['operatorId' => 'orange', 'phoneNumber' => '+221771234567', 'amountXof' => 1000, 'pin' => '123456']],
            'paiement marchand' => ['/api/payments/merchants/pay', ['merchantId' => 'm', 'amountXof' => 1000, 'pin' => '123456']],
            'conversion devise' => ['/api/foreign-balances/convert-from-xof', ['currency' => 'EUR', 'amountXof' => 1000]],
        ];
    }

    #[DataProvider('moneyRoutes')]
    public function test_an_unverified_account_cannot_move_money(string $uri, array $payload): void
    {
        foreach (['notStarted', 'pending', 'review', 'rejected'] as $status) {
            $account = $this->account($status);

            $this->postJson($uri, $payload, $this->headers($account))
                ->assertStatus(403)
                ->assertJsonPath('code', 'KYC_REQUIRED');
        }
    }

    public function test_reading_the_account_stays_open_before_verification(): void
    {
        $account = $this->account('pending');

        $this->getJson('/api/accounts/me/balance', $this->headers($account))
            ->assertOk();
    }
}
