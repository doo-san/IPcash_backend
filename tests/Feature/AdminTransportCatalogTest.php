<?php

namespace Tests\Feature;

use App\Filament\Resources\TransportLineResource;
use App\Filament\Resources\TransportLineResource\Pages\CreateTransportLine;
use App\Filament\Resources\TransportLineResource\Pages\EditTransportLine;
use App\Filament\Resources\TransportLineResource\RelationManagers\FaresRelationManager;
use App\Filament\Resources\TransportLineResource\RelationManagers\StationsRelationManager;
use App\Models\TransportLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Le catalogue SunuBRT et TER (lignes, gares, tarifs) se saisit entièrement
// dans le back-office, sur la fiche de la ligne.
class AdminTransportCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate('super_admin')));
    }

    public function test_the_catalog_starts_empty_and_the_pages_open(): void
    {
        $this->assertSame(0, TransportLine::count());

        $this->actingAs($this->admin)->get(TransportLineResource::getUrl('index'))->assertOk();
        $this->actingAs($this->admin)->get(TransportLineResource::getUrl('create'))->assertOk();
    }

    public function test_a_line_is_created_then_opened_to_add_its_stations(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CreateTransportLine::class)
            ->fillForm(['operator' => 'sunuBrt', 'name' => 'Ligne de test', 'notice' => 'Message saisi par l\'admin', 'position' => 0, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(TransportLineResource::getUrl('edit', ['record' => TransportLine::sole()]));

        $this->assertSame('Message saisi par l\'admin', TransportLine::sole()->notice);
    }

    public function test_stations_and_fares_are_managed_on_the_line_page(): void
    {
        $line = TransportLine::create(['operator' => 'ter', 'name' => 'Ligne de test']);
        $args = ['ownerRecord' => $line, 'pageClass' => EditTransportLine::class];

        Livewire::actingAs($this->admin)->test(StationsRelationManager::class, $args)
            ->callTableAction('create', data: ['name' => 'Gare A', 'zone' => 2, 'position' => 1, 'is_active' => true])
            ->assertHasNoTableActionErrors();
        $this->assertSame(2, $line->stations()->sole()->zone);

        Livewire::actingAs($this->admin)->test(FaresRelationManager::class, $args)
            ->callTableAction('create', data: ['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 1, 'price_xof' => 500, 'is_active' => true])
            ->assertHasNoTableActionErrors();
        $fare = $line->fares()->sole();
        $this->assertSame(500, $fare->price_xof);

        Livewire::actingAs($this->admin)->test(FaresRelationManager::class, $args)
            ->callTableAction('edit', $fare, data: ['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 1, 'price_xof' => 600, 'is_active' => true])
            ->assertHasNoTableActionErrors();
        $this->assertSame(600, $fare->fresh()->price_xof);
    }

    public function test_two_fares_for_the_same_class_and_zones_are_refused(): void
    {
        $line = TransportLine::create(['operator' => 'ter', 'name' => 'Ligne de test']);
        $line->fares()->create(['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 1, 'price_xof' => 500]);

        Livewire::actingAs($this->admin)
            ->test(FaresRelationManager::class, ['ownerRecord' => $line, 'pageClass' => EditTransportLine::class])
            ->callTableAction('create', data: ['ticket_class' => 'second', 'class_label' => '2e classe', 'zones' => 1, 'price_xof' => 700, 'is_active' => true])
            ->assertHasTableActionErrors(['zones']);

        $this->assertSame(1, $line->fares()->count());
    }
}
