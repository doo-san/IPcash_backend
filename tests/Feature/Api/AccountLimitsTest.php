<?php

namespace Tests\Feature\Api;

use App\Filament\Pages\AppConfigPage;
use App\Filament\Resources\AccountResource\Widgets\AccountActionsWidget;
use App\Filament\Support\Xof;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\Accounts\AccountLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Plafonds par palier, réglables dans l'admin, avec deux bornes distinctes :
// le solde détenu (200 000, 2 000 000 puis 4 000 000 F, plafond légal BCEAO)
// et le cumul mensuel des opérations (200 000, 2 000 000 puis 10 000 000 F,
// sous le plafond légal de 15 000 000 F).
class AccountLimitsTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $phone, int $balance = 0, int $tier = 1): Account
    {
        $account = Account::create(['phone_number' => $phone]);
        $account->pin_hash = bcrypt('123456');
        $account->kyc_status = 'verified';
        $account->balance_xof = $balance;
        $account->limit_tier = $tier;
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

    private function send(Account $from, Account $to, int $amountXof)
    {
        return $this->postJson('/api/transfers/p2p', [
            'recipientPhoneNumber' => $to->phone_number,
            'amountXof' => $amountXof,
            'pin' => '123456',
        ], $this->headers($from));
    }

    private function pastOperations(Account $account, int $totalXof): void
    {
        $account->transactions()->create([
            'type' => 'cashOut',
            'status' => 'completed',
            'amount_xof' => -$totalXof,
            'fee_xof' => 0,
            'reference' => 'OLD-'.Str::random(6),
        ]);
    }

    public function test_a_deposit_that_would_exceed_the_balance_cap_is_refused(): void
    {
        $account = $this->account('+221771111111', 150000);

        $this->postJson('/api/cashin', [
            'providerId' => 'orange-money', 'sourcePhoneNumber' => '+221771111111', 'amountXof' => 60000,
        ], $this->headers($account))
            ->assertStatus(422)
            ->assertJsonPath('code', 'LIMIT_EXCEEDED');

        $this->assertSame(150000, $account->fresh()->balance_xof);
    }

    public function test_pockets_count_in_the_balance_held(): void
    {
        $account = $this->account('+221771111111', 100000);
        $account->pockets()->create(['name' => 'Coffre', 'balance_xof' => 90000]);

        $this->postJson('/api/cashin', [
            'providerId' => 'orange-money', 'sourcePhoneNumber' => '+221771111111', 'amountXof' => 20000,
        ], $this->headers($account))->assertJsonPath('code', 'LIMIT_EXCEEDED');
    }

    public function test_the_monthly_volume_caps_outgoing_operations(): void
    {
        $sender = $this->account('+221771111111', 100000);
        $recipient = $this->account('+221772222222');
        $this->pastOperations($sender, 190000);

        $this->send($sender, $recipient, 20000)
            ->assertStatus(422)
            ->assertJsonPath('code', 'LIMIT_EXCEEDED');

        $this->send($sender, $recipient, 10000)->assertStatus(202);
    }

    public function test_last_month_operations_do_not_count(): void
    {
        $sender = $this->account('+221771111111', 100000);
        $recipient = $this->account('+221772222222');
        $this->travel(-1)->months();
        $this->pastOperations($sender, 190000);
        $this->travelBack();

        $this->send($sender, $recipient, 50000)->assertStatus(202);
    }

    public function test_a_recipient_at_the_cap_cannot_receive_without_revealing_their_balance(): void
    {
        $sender = $this->account('+221771111111', 100000);
        $recipient = $this->account('+221772222222', 190000);

        $this->send($sender, $recipient, 20000)
            ->assertStatus(422)
            ->assertJsonPath('code', 'RECIPIENT_LIMIT_EXCEEDED')
            ->assertJsonMissingPath('capXof');

        $this->assertSame(100000, $sender->fresh()->balance_xof);
    }

    public function test_a_higher_tier_lifts_the_cap(): void
    {
        $sender = $this->account('+221771111111', 500000, tier: 2);
        $recipient = $this->account('+221772222222', 0, tier: 2);

        $this->send($sender, $recipient, 300000)->assertStatus(202);
    }

    public function test_limits_endpoint_reports_tier_usage_and_next_cap(): void
    {
        $account = $this->account('+221771111111', 50000);
        $this->pastOperations($account, 30000);

        $this->getJson('/api/accounts/me/limits', $this->headers($account))
            ->assertOk()
            ->assertExactJson([
                'tier' => 1,
                'capXof' => 200000,
                'monthlyCapXof' => 200000,
                'holdingsXof' => 50000,
                'monthlyVolumeXof' => 30000,
                'nextTierCapXof' => 2000000,
                'nextTierMonthlyCapXof' => 2000000,
                'requestedTier' => null,
            ]);
    }

    public function test_a_client_requests_the_next_tier_once(): void
    {
        $account = $this->account('+221771111111');

        $this->postJson('/api/accounts/me/limits/upgrade-request', [], $this->headers($account))
            ->assertStatus(202)
            ->assertJsonPath('requestedTier', 2);
        $this->postJson('/api/accounts/me/limits/upgrade-request', [], $this->headers($account))
            ->assertStatus(202)
            ->assertJsonPath('requestedTier', 2);

        $this->assertSame(1, $account->fresh()->limit_tier);
    }

    public function test_the_top_tier_cannot_be_raised(): void
    {
        $account = $this->account('+221771111111', tier: 3);

        $this->postJson('/api/accounts/me/limits/upgrade-request', [], $this->headers($account))
            ->assertStatus(409)
            ->assertJsonPath('code', 'LIMIT_TIER_MAX');
    }

    public function test_an_unverified_client_cannot_request_an_upgrade(): void
    {
        $account = $this->account('+221771111111');
        $account->kyc_status = 'pending';
        $account->save();

        $this->postJson('/api/accounts/me/limits/upgrade-request', [], $this->headers($account))
            ->assertStatus(403)
            ->assertJsonPath('code', 'KYC_REQUIRED');
    }

    public function test_a_super_admin_grants_the_requested_tier(): void
    {
        $account = $this->account('+221771111111');
        $account->forceFill(['limit_upgrade_requested_tier' => 2, 'limit_upgrade_requested_at' => now()])->save();
        $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));

        Livewire::actingAs($admin)
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->callAction('approveLimitUpgrade', data: ['reason' => 'Justificatif de revenus vérifié']);

        $fresh = $account->fresh();
        $this->assertSame(2, $fresh->limit_tier);
        $this->assertNull($fresh->limit_upgrade_requested_tier);
    }

    public function test_support_staff_cannot_grant_a_tier(): void
    {
        $account = $this->account('+221771111111');
        $account->forceFill(['limit_upgrade_requested_tier' => 2])->save();
        $support = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('support')));

        Livewire::actingAs($support)
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->assertActionHidden('approveLimitUpgrade');
    }

    public function test_default_caps_keep_balance_and_monthly_volume_apart(): void
    {
        $this->assertSame([1 => 200000, 2 => 2000000, 3 => 4000000], AccountLimits::holdingsCaps());
        $this->assertSame([1 => 200000, 2 => 2000000, 3 => 10000000], AccountLimits::monthlyCaps());
    }

    public function test_at_the_top_tier_the_monthly_volume_can_exceed_the_balance_cap(): void
    {
        // Solde maximum 4 000 000 F, mais 10 000 000 F d'opérations par mois :
        // un client qui a déjà fait 5 000 000 F ce mois peut encore envoyer.
        $sender = $this->account('+221771111111', 1000000, tier: 3);
        $recipient = $this->account('+221772222222', 0, tier: 3);
        $this->pastOperations($sender, 5000000);

        $this->send($sender, $recipient, 500000)->assertStatus(202);
    }

    public function test_the_monthly_cap_is_checked_on_its_own(): void
    {
        $this->set('limit_tier_1_monthly_xof', '50000');
        $sender = $this->account('+221771111111', 100000);
        $recipient = $this->account('+221772222222');

        // Le solde (100 000 F sur 200 000 F) n'est pas en cause : seul le
        // plafond mensuel, abaissé à 50 000 F, refuse l'envoi.
        $this->send($sender, $recipient, 60000)
            ->assertStatus(422)
            ->assertJsonPath('code', 'LIMIT_EXCEEDED');
        $this->send($sender, $recipient, 40000)->assertStatus(202);
    }

    public function test_tier_caps_set_in_the_admin_apply_to_the_api(): void
    {
        $this->set('limit_tier_1_holdings_xof', '300000');
        $this->set('limit_tier_1_monthly_xof', '500000');
        $account = $this->account('+221771111111', 250000);

        $this->getJson('/api/accounts/me/limits', $this->headers($account))
            ->assertOk()
            ->assertJsonPath('capXof', 300000)
            ->assertJsonPath('monthlyCapXof', 500000);
    }

    public function test_stored_caps_above_the_legal_ceilings_are_never_applied(): void
    {
        $this->set('limit_tier_3_holdings_xof', '10000000');
        $this->set('limit_tier_3_monthly_xof', '20000000');

        $this->assertSame(4000000, AccountLimits::holdingsCaps()[3]);
        $this->assertSame(15000000, AccountLimits::monthlyCaps()[3]);
    }

    public function test_the_admin_form_refuses_caps_above_the_legal_ceilings_or_out_of_order(): void
    {
        $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));

        foreach ([
            'limit_tier_3_holdings_xof' => 5000000,
            'limit_tier_3_monthly_xof' => 16000000,
            'limit_tier_2_holdings_xof' => 100000,
            'limit_tier_2_monthly_xof' => 100000,
        ] as $field => $value) {
            Livewire::actingAs($admin)
                ->test(AppConfigPage::class)
                ->set("data.{$field}", $value)
                ->call('save')
                ->assertHasErrors(["data.{$field}"]);
        }

        $this->assertSame(0, AppSetting::query()->where('key', 'like', 'limit_tier_%')->count());
    }

    public function test_the_admin_shows_both_caps_of_a_tier(): void
    {
        $this->assertSame(
            'Palier 3 : '.Xof::format(4000000).' détenus, '.Xof::format(10000000).' par mois',
            AccountLimits::tierLabel(3),
        );
    }

    private function set(string $key, string $value): void
    {
        AppSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
