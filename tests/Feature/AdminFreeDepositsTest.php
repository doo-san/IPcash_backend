<?php

namespace Tests\Feature;

use App\Filament\Resources\FeeRuleResource\Pages\CreateFeeRule;
use App\Models\FeeRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Les dépôts sont toujours gratuits : l'admin ne propose pas de frais de dépôt.
class AdminFreeDepositsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deposit_fee_rule_cannot_be_created(): void
    {
        $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));

        Livewire::actingAs($admin)
            ->test(CreateFeeRule::class)
            ->fillForm(['scope' => 'cashIn', 'type' => 'percent', 'value' => 100])
            ->call('create')
            ->assertHasFormErrors(['scope']);

        $this->assertSame(0, FeeRule::count());
    }

    public function test_other_operations_can_still_have_fees(): void
    {
        $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));

        Livewire::actingAs($admin)
            ->test(CreateFeeRule::class)
            ->fillForm(['scope' => 'cashOut', 'type' => 'percent', 'value' => 100])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, FeeRule::count());
    }
}
