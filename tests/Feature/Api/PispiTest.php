<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// PI-SPI : fermé par défaut, réservé aux identités vérifiées et, sans
// participant agréé connecté, jamais d'alias fabriqué par IPCash.
class PispiTest extends TestCase
{
    use RefreshDatabase;

    private function headers(string $kyc = 'verified'): array
    {
        $account = Account::create(['phone_number' => '+221771111111']);
        $account->kyc_status = $kyc;
        $account->pin_hash = bcrypt('123456');
        $account->balance_xof = 50000;
        $account->save();

        return ['Authorization' => 'Bearer '.$account->createToken('test')->plainTextToken];
    }

    private function open(): void
    {
        AppSetting::updateOrCreate(['key' => 'feature_pispi_enabled'], ['value' => '1']);
    }

    public function test_pispi_is_closed_by_default(): void
    {
        $this->getJson('/api/config')->assertOk()->assertJsonPath('features.pispi', false);

        $headers = $this->headers();
        $this->getJson('/api/pispi/alias', $headers)
            ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
        $this->postJson('/api/pispi/alias', ['withPhoneNumber' => false], $headers)
            ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
    }

    public function test_once_open_it_never_invents_an_alias(): void
    {
        $this->open();
        $headers = $this->headers();

        $this->getJson('/api/pispi/alias', $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING'])->assertJsonMissingPath('alias');
        $this->postJson('/api/pispi/alias', ['withPhoneNumber' => true], $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING'])->assertJsonMissingPath('paymentAddress');
    }

    public function test_it_needs_a_session_and_a_verified_identity(): void
    {
        $this->open();

        $this->getJson('/api/pispi/alias')->assertUnauthorized();
        $this->getJson('/api/pispi/alias', $this->headers('pending'))
            ->assertForbidden()->assertJsonMissing(['code' => 'FEATURE_DISABLED']);
    }

    public function test_the_phone_number_choice_must_be_explicit(): void
    {
        $this->open();

        $this->postJson('/api/pispi/alias', [], $this->headers())->assertStatus(422);
    }

    public function test_sending_routes_are_closed_by_default(): void
    {
        $headers = $this->headers() + ['Idempotency-Key' => (string) Str::uuid()];

        $this->getJson('/api/pispi/participants', $headers)->assertForbidden();
        foreach (['recipients/resolve', 'transfers/quote', 'transfers'] as $route) {
            $this->postJson("/api/pispi/{$route}", [], $headers)
                ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
        }
        $this->assertSame(0, Transaction::count());
    }

    public function test_no_recipient_is_ever_invented(): void
    {
        $this->open();
        $headers = $this->headers();

        $this->getJson('/api/pispi/participants', $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        foreach ([
            ['alias' => '+221770000001'],
            ['participantId' => 'p1', 'accountNumber' => '1001'],
        ] as $destination) {
            $this->postJson('/api/pispi/recipients/resolve', $destination, $headers)
                ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING'])->assertJsonMissingPath('name');
        }
        $this->postJson('/api/pispi/transfers/quote', ['recipientToken' => 't', 'amountXof' => 1000], $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
    }

    public function test_a_destination_is_an_alias_or_a_full_account_never_both(): void
    {
        $this->open();
        $headers = $this->headers();

        foreach ([
            [],
            ['participantId' => 'p1'],
            ['accountNumber' => '1001'],
            ['alias' => '+221770000001', 'participantId' => 'p1', 'accountNumber' => '1001'],
        ] as $destination) {
            $this->postJson('/api/pispi/recipients/resolve', $destination, $headers)->assertStatus(422);
        }
    }

    public function test_sending_checks_the_pin_then_debits_nothing_and_leaves_one_failed_trace(): void
    {
        $this->open();
        $headers = $this->headers();
        $body = ['recipientToken' => 't', 'amountXof' => 5000, 'reference' => 'CAISSE1', 'pin' => '123456'];

        $this->postJson('/api/pispi/transfers', $body, $headers)->assertStatus(400)->assertJson(['code' => 'BAD_REQUEST']);

        $headers['Idempotency-Key'] = (string) Str::uuid();
        $this->postJson('/api/pispi/transfers', ['pin' => '000000'] + $body, $headers)->assertUnauthorized();
        $this->assertSame(0, Transaction::count());

        foreach (range(1, 2) as $attempt) {
            $this->postJson('/api/pispi/transfers', $body, $headers)
                ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        }

        $transaction = Transaction::sole();
        $this->assertSame('pispiTransferOut', $transaction->type->value);
        $this->assertSame('failed', $transaction->status->value);
        $this->assertSame(50000, Account::sole()->balance_xof);
    }
}
