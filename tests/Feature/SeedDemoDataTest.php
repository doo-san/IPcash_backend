<?php

namespace Tests\Feature;

use App\Console\Commands\SeedDemoData;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeedDemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('demo:seed')->assertFailed();

        $this->assertSame(0, Account::count());
    }

    public function test_it_creates_three_consistent_demo_clients(): void
    {
        Storage::fake('kyc');

        $this->artisan('demo:seed')->assertSuccessful();

        $awa = Account::where('phone_number', '+221700000001')->firstOrFail();
        $moussa = Account::where('phone_number', '+221700000002')->firstOrFail();
        $fatou = Account::where('phone_number', '+221700000003')->firstOrFail();

        // Chaque solde correspond exactement à son historique.
        $this->assertSame(150000 - 25000 - 30000, $awa->balance_xof);
        $this->assertSame(30000, $awa->pockets()->sole()->balance_xof);
        $this->assertSame(60000 + 25000, $moussa->balance_xof);
        $this->assertSame(0, $fatou->balance_xof);

        $this->assertSame('verified', $awa->kyc_status->value);
        $this->assertSame(2, $moussa->limit_upgrade_requested_tier);
        $this->assertTrue(Hash::check(SeedDemoData::PIN, $fatou->pin_hash));

        $kyc = $fatou->kycDocuments()->sole();
        $this->assertSame('pending', $kyc->status->value ?? $kyc->status);
        foreach ([$kyc->front_path, $kyc->back_path, $kyc->selfie_path] as $path) {
            Storage::disk('kyc')->assertExists($path);
        }

        $this->assertTrue($awa->transactions()->where('created_at', '<', now()->subDays(4))->exists());
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        Storage::fake('kyc');
        $this->artisan('demo:seed')->assertSuccessful();
        $balance = Account::where('phone_number', '+221700000001')->value('balance_xof');

        $this->artisan('demo:seed')->assertSuccessful();

        $this->assertSame(3, Account::count());
        $this->assertSame($balance, Account::where('phone_number', '+221700000001')->value('balance_xof'));
    }

    public function test_it_creates_a_support_access_for_the_evaluator(): void
    {
        Storage::fake('kyc');

        $this->artisan('demo:seed', ['--support-email' => 'evaluateur@example.org'])->assertSuccessful();

        $user = User::where('email', 'evaluateur@example.org')->firstOrFail();
        $this->assertTrue($user->hasRole('support'));
        $this->assertFalse($user->hasRole('super_admin'));
    }
}
