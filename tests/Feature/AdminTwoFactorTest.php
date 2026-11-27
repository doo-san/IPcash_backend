<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\TwoFactorChallenge;
use App\Filament\Pages\Auth\TwoFactorSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.two_factor_required' => true]);
        $this->admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));
    }

    private function enableTwoFactor(): string
    {
        $secret = (new Google2FA)->generateSecretKey(32);
        $this->admin->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        return $secret;
    }

    public function test_an_admin_without_two_factor_is_sent_to_the_setup_page(): void
    {
        $this->actingAs($this->admin)->get('/admin')
            ->assertRedirect(route('filament.admin.pages.two-factor-setup'));
    }

    public function test_setup_saves_the_secret_encrypted_once_a_valid_code_is_entered(): void
    {
        $this->actingAs($this->admin);
        $component = Livewire::test(TwoFactorSetup::class);
        $secret = $component->get('secret');

        $component->set('data.code', '000000')->call('confirm')->assertHasErrors('data.code');
        $this->assertFalse($this->admin->fresh()->hasTwoFactorEnabled());

        $component->set('data.code', (new Google2FA)->getCurrentOtp($secret))->call('confirm')->assertHasNoErrors();

        $fresh = $this->admin->fresh();
        $this->assertTrue($fresh->hasTwoFactorEnabled());
        $this->assertSame($secret, $fresh->two_factor_secret);
        $this->assertNotSame($secret, $fresh->getRawOriginal('two_factor_secret'));
        $this->actingAs($fresh)->get('/admin')->assertOk();
    }

    public function test_an_admin_with_two_factor_must_enter_a_code_each_session(): void
    {
        $this->enableTwoFactor();

        $this->actingAs($this->admin)->get('/admin/accounts')
            ->assertRedirect(route('filament.admin.pages.two-factor-challenge'));
    }

    public function test_a_wrong_code_keeps_the_back_office_closed(): void
    {
        $this->enableTwoFactor();
        $this->actingAs($this->admin);

        Livewire::test(TwoFactorChallenge::class)
            ->set('data.code', '123456')
            ->call('verify')
            ->assertHasErrors('data.code');

        $this->get('/admin')->assertRedirect(route('filament.admin.pages.two-factor-challenge'));
    }

    public function test_a_valid_code_opens_the_back_office(): void
    {
        $secret = $this->enableTwoFactor();
        $this->actingAs($this->admin);

        Livewire::test(TwoFactorChallenge::class)
            ->set('data.code', (new Google2FA)->getCurrentOtp($secret))
            ->call('verify')
            ->assertHasNoErrors();

        $this->get('/admin')->assertOk();
    }

    public function test_attempts_are_limited(): void
    {
        $this->enableTwoFactor();
        $this->actingAs($this->admin);
        $component = Livewire::test(TwoFactorChallenge::class);

        for ($i = 0; $i < 5; $i++) {
            $component->set('data.code', '111111')->call('verify');
        }

        $component->set('data.code', '111111')->call('verify')
            ->assertHasErrors(['data.code' => 'Trop de tentatives. Réessayez dans une minute.']);
    }

    public function test_the_secret_never_appears_in_the_model_serialization(): void
    {
        $this->enableTwoFactor();

        $this->assertArrayNotHasKey('two_factor_secret', $this->admin->fresh()->toArray());
    }

    public function test_the_reset_command_clears_two_factor(): void
    {
        $this->enableTwoFactor();

        $this->artisan('admin:reset-two-factor', ['email' => $this->admin->email])->assertSuccessful();

        $this->assertFalse($this->admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_when_not_required_the_back_office_opens_directly(): void
    {
        config(['admin.two_factor_required' => false]);

        $this->actingAs($this->admin)->get('/admin')->assertOk();
    }
}
