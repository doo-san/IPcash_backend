<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Country;
use App\Models\ExchangeRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Catalogues que l'app lit au lieu de les coder en dur : pays de saisie du
// numéro (avant connexion) et taux de change d'affichage.
class PublicCatalogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_countries_are_readable_before_sign_in_and_only_active_ones(): void
    {
        Country::create(['dial_code' => '+221', 'name' => 'Sénégal', 'flag' => '🇸🇳', 'min_digits' => 9, 'max_digits' => 9, 'mobile_prefixes' => ['77'], 'currency_code' => 'XOF', 'is_active' => true]);
        Country::create(['dial_code' => '+227', 'name' => 'Niger', 'flag' => '🇳🇪', 'min_digits' => 8, 'max_digits' => 8, 'currency_code' => 'XOF', 'is_active' => false]);

        $this->getJson('/api/providers/countries')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.dialCode', '+221')
            ->assertJsonPath('0.mobilePrefixes', ['77']);
    }

    public function test_display_rates_stay_available_when_cashchange_is_closed(): void
    {
        AppSetting::updateOrCreate(['key' => 'feature_cashchange_enabled'], ['value' => '0']);
        ExchangeRate::updateOrCreate(['currency_code' => 'USD'], ['name' => 'Dollar américain', 'flag' => '🇺🇸', 'rate_to_xof' => 575.5, 'is_pegged_to_xof' => false]);
        $account = Account::create(['phone_number' => '+221771111111']);

        $rate = $this->getJson('/api/exchange-rates', ['Authorization' => 'Bearer '.$account->createToken('t')->plainTextToken])
            ->assertOk()
            ->collect()
            ->firstWhere('currencyCode', 'USD');

        $this->assertEquals(575.5, $rate['rateToXof']);
        $this->assertNotNull($rate['updatedAt']);

        $this->getJson('/api/foreign-balances', ['Authorization' => 'Bearer '.$account->createToken('t')->plainTextToken])
            ->assertStatus(403);
    }
}
