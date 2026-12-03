<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
