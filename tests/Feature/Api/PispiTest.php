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
            ['alias' => '+221770000001', 'accountType' => 'other'],
            ['participantId' => 'p1', 'accountNumber' => '1001', 'accountType' => 'rib'],
        ] as $destination) {
            $this->postJson('/api/pispi/recipients/resolve', $destination, $headers)->assertStatus(422);
        }

        foreach (['iban', 'other'] as $accountType) {
            $this->postJson('/api/pispi/recipients/resolve', [
                'participantId' => 'p1', 'accountNumber' => 'SN81T00010000100000000000400', 'accountType' => $accountType,
            ], $headers)->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        }
    }

    public function test_deleting_the_alias_is_closed_by_default_then_pending(): void
    {
        $headers = $this->headers();
        $this->deleteJson('/api/pispi/alias', [], $headers)
            ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);

        $this->open();
        $this->deleteJson('/api/pispi/alias', [], $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
    }

    public function test_contact_lookup_is_closed_by_default_validated_then_pending(): void
    {
        $headers = $this->headers();
        $body = ['phoneNumbers' => ['+221770000001', '+2250700000002']];
        $this->postJson('/api/pispi/contacts/lookup', $body, $headers)
            ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);

        $this->open();
        // Six recherches par minute, refus compris : quatre cas invalides
        // plus la demande fermée et la demande valide.
        foreach ([
            ['phoneNumbers' => []],
            ['phoneNumbers' => ['770000001']],
            ['phoneNumbers' => ['+221 77 000 00 01']],
            ['phoneNumbers' => array_fill(0, 501, '+221770000001')],
        ] as $invalid) {
            $this->postJson('/api/pispi/contacts/lookup', $invalid, $headers)->assertUnprocessable();
        }

        $this->postJson('/api/pispi/contacts/lookup', $body, $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
    }

    public function test_contact_lookup_is_rate_limited(): void
    {
        $this->open();
        $headers = $this->headers();
        $body = ['phoneNumbers' => ['+221770000001']];
        foreach (range(1, 6) as $attempt) {
            $this->postJson('/api/pispi/contacts/lookup', $body, $headers)->assertStatus(400);
        }

        $this->postJson('/api/pispi/contacts/lookup', $body, $headers)->assertStatus(429);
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
        $this->assertSame('CAISSE1', $transaction->pispi_tx_id);
        $this->assertNull($transaction->pispi_end_to_end_id);
        $this->assertSame('failed', $transaction->status->value);
        $this->assertSame(50000, Account::sole()->balance_xof);
    }

    private function pispiTransaction(Account $account, string $type, int $amountXof, string $status = 'completed'): Transaction
    {
        return $account->transactions()->create([
            'type' => $type,
            'status' => $status,
            'amount_xof' => $amountXof,
            'reference' => 'PISPI-'.Str::random(10),
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function correctionWrites(string $transactionId): array
    {
        return [
            "transactions/{$transactionId}/return" => ['pin' => '123456'],
            "transactions/{$transactionId}/cancellation" => ['reason' => 'duplicate'],
            "transactions/{$transactionId}/cancellation/accept" => ['pin' => '123456'],
            "transactions/{$transactionId}/cancellation/decline" => [],
        ];
    }

    public function test_request_and_correction_routes_are_closed_by_default(): void
    {
        $headers = $this->headers() + ['Idempotency-Key' => (string) Str::uuid()];
        $received = $this->pispiTransaction(Account::sole(), 'pispiTransferIn', 3000);

        foreach (['payment-requests', "transactions/{$received->id}/correction"] as $route) {
            $this->getJson("/api/pispi/{$route}", $headers)
                ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
        }
        $writes = $this->correctionWrites($received->id) + [
            'payment-requests' => [],
            'payment-requests/r1/quote' => [],
            'payment-requests/r1/accept' => ['pin' => '123456'],
            'payment-requests/r1/decline' => [],
        ];
        foreach ($writes as $route => $body) {
            $this->postJson("/api/pispi/{$route}", $body, $headers)
                ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
        }
        $this->assertSame(1, Transaction::count());
    }

    public function test_no_payment_request_is_ever_invented(): void
    {
        $this->open();
        $headers = $this->headers();

        $this->getJson('/api/pispi/payment-requests', $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        $this->postJson('/api/pispi/payment-requests', ['recipientToken' => 't', 'amountXof' => 1000], $headers)
            ->assertStatus(400)->assertJson(['code' => 'BAD_REQUEST']);

        foreach ([
            'payment-requests' => ['recipientToken' => 't', 'amountXof' => 1000, 'note' => 'Loyer'],
            'payment-requests/r1/quote' => [],
            'payment-requests/r1/accept' => ['pin' => '123456'],
            'payment-requests/r1/decline' => [],
        ] as $route => $body) {
            $this->postJson("/api/pispi/{$route}", $body, ['Idempotency-Key' => (string) Str::uuid()] + $headers)
                ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING'])->assertJsonMissingPath('id');
        }
        $this->postJson('/api/pispi/payment-requests/r1/accept', ['pin' => '000000'], ['Idempotency-Key' => (string) Str::uuid()] + $headers)
            ->assertUnauthorized();
        $this->assertSame(0, Transaction::count());
        $this->assertSame(50000, Account::sole()->balance_xof);
    }

    public function test_returning_funds_checks_the_pin_then_debits_nothing_and_leaves_one_failed_trace(): void
    {
        $this->open();
        $headers = $this->headers();
        $received = $this->pispiTransaction(Account::sole(), 'pispiTransferIn', 3000);

        foreach (['return', 'cancellation/accept'] as $action) {
            $url = "/api/pispi/transactions/{$received->id}/{$action}";
            $this->postJson($url, ['pin' => '123456'], $headers)->assertStatus(400)->assertJson(['code' => 'BAD_REQUEST']);
            $this->postJson($url, ['pin' => '000000'], ['Idempotency-Key' => (string) Str::uuid()] + $headers)->assertUnauthorized();

            $key = ['Idempotency-Key' => (string) Str::uuid()];
            foreach (range(1, 2) as $attempt) {
                $this->postJson($url, ['pin' => '123456'], $key + $headers)
                    ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
            }
        }

        $traces = Transaction::where('type', 'pispiReturnOut')->get();
        $this->assertCount(2, $traces);
        $this->assertSame([-3000, -3000], $traces->pluck('amount_xof')->all());
        $this->assertSame(['failed'], $traces->pluck('status.value')->unique()->all());
        $this->assertSame(50000, Account::sole()->balance_xof);
    }

    public function test_a_correction_only_touches_ones_own_confirmed_pispi_transactions(): void
    {
        $this->open();
        $headers = $this->headers();
        $mine = Account::sole();
        $other = Account::create(['phone_number' => '+221772222222']);

        foreach ([
            $this->pispiTransaction($other, 'pispiTransferIn', 3000),
            $this->pispiTransaction($other, 'pispiTransferOut', -3000),
            $this->pispiTransaction($mine, 'transferIn', 3000),
            $this->pispiTransaction($mine, 'pispiTransferIn', 3000, 'pending'),
        ] as $transaction) {
            $this->getJson("/api/pispi/transactions/{$transaction->id}/correction", $headers)->assertNotFound();
            foreach ($this->correctionWrites($transaction->id) as $route => $body) {
                $this->postJson("/api/pispi/{$route}", $body, ['Idempotency-Key' => (string) Str::uuid()] + $headers)
                    ->assertNotFound();
            }
        }

        // On ne rend que ce qu'on a reçu, on n'annule que ce qu'on a envoyé.
        $sent = $this->pispiTransaction($mine, 'pispiTransferOut', -3000);
        $received = $this->pispiTransaction($mine, 'pispiTransferIn', 3000);
        $post = fn (string $route, array $body) => $this->postJson(
            "/api/pispi/transactions/{$route}",
            $body,
            ['Idempotency-Key' => (string) Str::uuid()] + $headers,
        );
        $post("{$sent->id}/return", ['pin' => '123456'])->assertNotFound();
        $post("{$received->id}/cancellation", ['reason' => 'duplicate'])->assertNotFound();
        $post("{$sent->id}/cancellation", ['reason' => 'autre'])->assertStatus(422);
        $post("{$sent->id}/cancellation", ['reason' => 'duplicate'])
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        $this->getJson("/api/pispi/transactions/{$sent->id}/correction", $headers)
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
        $this->assertSame(0, Transaction::where('type', 'pispiReturnOut')->count());
    }
}
