<?php

namespace Tests\Feature\Api;

use App\Enums\FeeScope;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\FeeRule;
use App\Models\Transaction;
use App\Models\TransportLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// Billets SunuBRT et TER : fermé par défaut, catalogue lu dans le
// back-office uniquement, prix toujours calculé par le serveur, et aucun
// billet fabriqué tant qu'aucun opérateur n'est connecté (règle 9).
class TransportTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['phone_number' => '+221772222222']);
        $this->account->kyc_status = 'verified';
        $this->account->pin_hash = bcrypt('123456');
        $this->account->balance_xof = 50000;
        $this->account->save();
    }

    private function headers(?Account $account = null): array
    {
        return [
            'Authorization' => 'Bearer '.($account ?? $this->account)->createToken('test')->plainTextToken,
            'Idempotency-Key' => Str::uuid()->toString(),
        ];
    }

    private function open(): void
    {
        AppSetting::updateOrCreate(['key' => 'feature_transport_enabled'], ['value' => '1']);
    }

    /** Ligne de test à trois gares : zones 1, 1 et 2, tarifs fictifs. */
    private function line(): array
    {
        $line = TransportLine::create(['operator' => 'ter', 'name' => 'Ligne de test', 'notice' => 'Message de test']);
        $a = $line->stations()->create(['name' => 'Gare A', 'zone' => 1, 'position' => 1]);
        $b = $line->stations()->create(['name' => 'Gare B', 'zone' => 1, 'position' => 2]);
        $c = $line->stations()->create(['name' => 'Gare C', 'zone' => 2, 'position' => 3]);
        $line->fares()->create(['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 1, 'price_xof' => 500]);
        $line->fares()->create(['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 2, 'price_xof' => 1000]);
        $line->fares()->create(['ticket_class' => 'first', 'class_label' => '1re classe', 'zones' => 1, 'price_xof' => 2500]);

        return [$line, $a, $b, $c];
    }

    private function trip(TransportLine $line, $from, $to, array $extra = []): array
    {
        return [
            'lineId' => $line->id,
            'fromStationId' => $from->id,
            'toStationId' => $to->id,
            'ticketClass' => 'second',
            ...$extra,
        ];
    }

    public function test_transport_is_closed_by_default(): void
    {
        $this->getJson('/api/config')->assertOk()->assertJsonPath('features.transport', false);

        $this->getJson('/api/transport/lines', $this->headers())
            ->assertForbidden()->assertJson(['code' => 'FEATURE_DISABLED']);
    }

    public function test_no_line_is_invented_when_the_catalog_is_empty(): void
    {
        $this->open();

        $this->getJson('/api/transport/lines', $this->headers())->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_lines_list_active_stations_and_classes_only(): void
    {
        $this->open();
        [$line, $a] = $this->line();
        $line->stations()->create(['name' => 'Gare fermée', 'zone' => 1, 'is_active' => false]);
        $line->fares()->create(['ticket_class' => 'night', 'class_label' => 'Nuit', 'zones' => 1, 'price_xof' => 900, 'is_active' => false]);
        // Ni ligne inactive, ni ligne sans tarif.
        TransportLine::create(['operator' => 'sunuBrt', 'name' => 'Fermée', 'is_active' => false]);
        $empty = TransportLine::create(['operator' => 'sunuBrt', 'name' => 'Sans tarif']);
        $empty->stations()->createMany([['name' => 'X'], ['name' => 'Y']]);

        $json = $this->getJson('/api/transport/lines', $this->headers())->assertOk()->json('data');

        $this->assertCount(1, $json);
        $this->assertSame('ter', $json[0]['operator']);
        $this->assertSame('Message de test', $json[0]['notice']);
        $this->assertNull($json[0]['ticketValidityMinutes']);
        $this->assertSame(['Gare A', 'Gare B', 'Gare C'], array_column($json[0]['stations'], 'name'));
        $this->assertSame((string) $a->id, $json[0]['stations'][0]['id']);
        $this->assertSame([['code' => 'second', 'label' => '2e classe'], ['code' => 'first', 'label' => '1re classe']], $json[0]['classes']);
    }

    public function test_a_sunubrt_ticket_is_valid_for_one_hour(): void
    {
        $this->open();
        $line = TransportLine::create(['operator' => 'sunuBrt', 'name' => 'Ligne BRT de test']);
        $line->stations()->createMany([['name' => 'X'], ['name' => 'Y']]);
        $line->fares()->create(['ticket_class' => 'single', 'class_label' => 'Ticket', 'zones' => 1, 'price_xof' => 400]);

        $this->getJson('/api/transport/lines', $this->headers())
            ->assertOk()->assertJsonPath('data.0.ticketValidityMinutes', 60);
    }

    public function test_quote_prices_by_zones_crossed_with_the_fee_rule(): void
    {
        $this->open();
        [$line, $a, $b, $c] = $this->line();
        FeeRule::create(['scope' => FeeScope::Transport, 'type' => 'fixed', 'value' => 50, 'is_active' => true]);

        $this->postJson('/api/transport/quote', $this->trip($line, $a, $b), $this->headers())
            ->assertOk()
            ->assertJson(['zones' => 1, 'priceXof' => 500, 'feeXof' => 50, 'totalXof' => 550])
            ->assertJsonMissingPath('quantity');

        // Sens inverse, deux zones.
        $this->postJson('/api/transport/quote', $this->trip($line, $c, $a), $this->headers())
            ->assertOk()->assertJson(['zones' => 2, 'priceXof' => 1000, 'totalXof' => 1050]);
    }

    public function test_quote_refuses_a_trip_without_a_fare(): void
    {
        $this->open();
        [$line, $a, , $c] = $this->line();

        $this->postJson('/api/transport/quote', $this->trip($line, $a, $c, ['ticketClass' => 'first']), $this->headers())
            ->assertUnprocessable()->assertJson(['code' => 'TRIP_UNAVAILABLE']);
    }

    public function test_quote_refuses_stations_from_another_line_or_a_same_station_trip(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();
        $other = TransportLine::create(['operator' => 'sunuBrt', 'name' => 'Autre']);
        $foreign = $other->stations()->create(['name' => 'Ailleurs']);

        $this->postJson('/api/transport/quote', $this->trip($line, $a, $foreign), $this->headers())
            ->assertUnprocessable()->assertJson(['code' => 'TRIP_UNAVAILABLE']);
        $this->postJson('/api/transport/quote', $this->trip($line, $a, $a), $this->headers())
            ->assertUnprocessable()->assertJsonValidationErrors('toStationId');
    }

    public function test_purchase_never_issues_a_ticket_and_records_the_attempt_once(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();
        $headers = $this->headers();
        // Un achat = un billet : une quantité envoyée par l'app est ignorée.
        $body = $this->trip($line, $a, $b, ['quantity' => 5, 'pin' => '123456']);

        foreach ([1, 2] as $_) {
            $this->postJson('/api/transport/purchase', $body, $headers)
                ->assertStatus(400)
                ->assertJson(['code' => 'INTEGRATION_PENDING'])
                ->assertJsonMissingPath('qrCode');
        }

        $this->assertSame(50000, $this->account->fresh()->balance_xof);
        $tx = Transaction::where('account_id', $this->account->id)->sole();
        $this->assertSame('transportTicket', $tx->type->value);
        $this->assertSame('failed', $tx->status->value);
        $this->assertSame(-500, $tx->amount_xof);
        $this->assertSame('TER', $tx->counterparty_name);
    }

    public function test_purchase_ignores_any_price_sent_by_the_app(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();

        $this->postJson('/api/transport/purchase', $this->trip($line, $a, $b, ['pin' => '123456', 'totalXof' => 1, 'priceXof' => 1]), $this->headers())
            ->assertStatus(400);

        $this->assertSame(-500, Transaction::where('account_id', $this->account->id)->sole()->amount_xof);
    }

    public function test_purchase_checks_pin_and_balance_first(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();
        $this->account->balance_xof = 100;
        $this->account->save();

        $this->postJson('/api/transport/purchase', $this->trip($line, $a, $b, ['pin' => '000000']), $this->headers())
            ->assertUnauthorized()->assertJson(['code' => 'UNAUTHORIZED']);
        $this->postJson('/api/transport/purchase', $this->trip($line, $a, $b, ['pin' => '123456']), $this->headers())
            ->assertStatus(402)->assertJson(['code' => 'INSUFFICIENT_FUNDS']);

        $this->assertSame(0, Transaction::where('account_id', $this->account->id)->count());
    }

    public function test_purchase_needs_a_verified_identity(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();
        $pending = Account::create(['phone_number' => '+221773333333']);
        $pending->kyc_status = 'pending';
        $pending->pin_hash = bcrypt('123456');
        $pending->balance_xof = 50000;
        $pending->save();

        $this->postJson('/api/transport/purchase', $this->trip($line, $a, $b, ['pin' => '123456']), $this->headers($pending))
            ->assertForbidden()->assertJsonMissing(['code' => 'FEATURE_DISABLED']);
        $this->assertSame(0, Transaction::count());
    }

    public function test_purchase_needs_an_idempotency_key(): void
    {
        $this->open();
        [$line, $a, $b] = $this->line();
        $body = $this->trip($line, $a, $b, ['pin' => '123456']);

        $headers = $this->headers();
        unset($headers['Idempotency-Key']);
        $this->postJson('/api/transport/purchase', $body, $headers)
            ->assertStatus(400)->assertJson(['code' => 'BAD_REQUEST']);
        $this->assertSame(0, Transaction::count());
    }

    public function test_tickets_are_never_invented(): void
    {
        $this->open();

        $this->getJson('/api/transport/tickets', $this->headers())
            ->assertStatus(400)->assertJson(['code' => 'INTEGRATION_PENDING']);
    }
}
