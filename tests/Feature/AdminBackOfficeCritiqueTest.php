<?php

namespace Tests\Feature;

use App\Enums\InsurancePolicyStatus;
use App\Enums\KycVerificationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Resources\AccountResource\Pages\EditAccount;
use App\Filament\Resources\AccountResource\Widgets\AccountActionsWidget;
use App\Filament\Resources\InsurancePolicyResource\Pages\ViewInsurancePolicy;
use App\Filament\Resources\KycDocumentResource\Pages\ListKycDocuments;
use App\Filament\Resources\KycDocumentResource\Pages\ViewKycDocument;
use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Filament\Resources\TransactionResource\Pages\ViewTransaction;
use App\Filament\Widgets\PendingWorkStatsWidget;
use App\Models\Account;
use App\Models\InsurancePolicy;
use App\Models\KycDocument;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Corrections issues de la critique du back-office (28/11/2026) : fiches
// détail renseignées, décisions sur l'écran de revue, libellés français,
// actions sensibles protégées et réservées au bon rôle, file de travail au
// tableau de bord.
class AdminBackOfficeCritiqueTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->assignRole(Role::findOrCreate($role)));
    }

    private function account(string $phone, array $attributes = []): Account
    {
        $account = Account::create(['phone_number' => $phone] + $attributes);
        $account->forceFill(['kyc_status' => $attributes['kyc_status'] ?? 'notStarted'])->save();

        return $account;
    }

    private function pendingKyc(Account $account, array $paths = [], ?string $submittedAt = null): KycDocument
    {
        return $account->kycDocuments()->create([
            'document_type' => 'nationalId',
            'status' => 'pending',
            'submitted_at' => $submittedAt ?? now(),
            'front_path' => $paths['front'] ?? 'kyc/front.jpg',
            'selfie_path' => $paths['selfie'] ?? 'kyc/selfie.jpg',
        ]);
    }

    // --- Fiches détail -----------------------------------------------------

    public function test_the_transaction_page_shows_its_details_and_the_failure_reason(): void
    {
        $account = $this->account('+221770100001', ['first_name' => 'Awa', 'last_name' => 'Sow']);
        $tx = $account->transactions()->create([
            'type' => TransactionType::CashOut, 'status' => TransactionStatus::Failed,
            'amount_xof' => -12500, 'fee_xof' => 125, 'reference' => 'IP-DETAIL1',
            'provider_reference' => 'WAVE-123', 'failure_reason' => 'Numéro Wave inconnu',
        ]);

        Livewire::actingAs($this->user('support'))
            ->test(ViewTransaction::class, ['record' => $tx->getRouteKey()])
            ->assertSee('Transaction IP-DETAIL1')
            ->assertSee('Retrait')
            ->assertSee('Échouée')
            ->assertSee("−12\u{202F}500\u{00A0}F\u{00A0}CFA")
            ->assertSee('WAVE-123')
            ->assertSee('Numéro Wave inconnu')
            ->assertSee('Awa Sow');
    }

    public function test_a_pending_operation_can_be_resolved_from_its_own_page(): void
    {
        $account = $this->account('+221770100002');
        $tx = $account->transactions()->create([
            'type' => TransactionType::CashIn, 'status' => TransactionStatus::Pending,
            'amount_xof' => 3000, 'reference' => 'IP-RESOLVE1',
        ]);

        Livewire::actingAs($this->user('super_admin'))
            ->test(ViewTransaction::class, ['record' => $tx->getRouteKey()])
            ->callAction('resolve', data: ['outcome' => 'completed', 'reason' => 'Confirmé par Wave']);

        $this->assertSame(TransactionStatus::Completed, $tx->fresh()->status);
        $this->assertSame(3000, $account->fresh()->balance_xof);
        $this->assertTrue(Activity::where('description', 'like', 'Opération résolue (confirmée)%')->exists());
    }

    public function test_support_sees_no_resolve_action_on_the_transaction_page(): void
    {
        $tx = $this->account('+221770100003')->transactions()->create([
            'type' => TransactionType::CashIn, 'status' => TransactionStatus::Pending,
            'amount_xof' => 3000, 'reference' => 'IP-RESOLVE2',
        ]);

        Livewire::actingAs($this->user('support'))
            ->test(ViewTransaction::class, ['record' => $tx->getRouteKey()])
            ->assertActionHidden('resolve')
            ->assertActionHidden('reverse');
    }

    // --- Libellés ------------------------------------------------------------

    public function test_transaction_types_and_statuses_are_shown_in_french(): void
    {
        $this->account('+221770100004')->transactions()->create([
            'type' => TransactionType::PocketTransferIn, 'status' => TransactionStatus::Reversed,
            'amount_xof' => 1000, 'reference' => 'IP-LABEL1',
        ]);

        Livewire::actingAs($this->user('support'))
            ->test(ListTransactions::class)
            ->assertSee('Versement en poche')
            ->assertSee('Inversée');
    }

    // --- Revue KYC -----------------------------------------------------------

    public function test_the_kyc_queue_lists_waiting_files_oldest_first_and_hides_decided_ones(): void
    {
        $old = $this->pendingKyc($this->account('+221770100005'), submittedAt: now()->subDays(3)->toDateTimeString());
        $recent = $this->pendingKyc($this->account('+221770100006'));
        $decided = $this->pendingKyc($this->account('+221770100007'));
        $decided->forceFill(['status' => 'verified'])->save();

        Livewire::actingAs($this->user('super_admin'))
            ->test(ListKycDocuments::class)
            ->assertCanSeeTableRecords([$old, $recent], inOrder: true)
            ->assertCanNotSeeTableRecords([$decided]);
    }

    public function test_approving_from_the_review_page_moves_on_to_the_next_file(): void
    {
        $current = $this->pendingKyc($this->account('+221770100008'), submittedAt: now()->subDay()->toDateTimeString());
        $next = $this->pendingKyc($this->account('+221770100009'));

        Livewire::actingAs($this->user('super_admin'))
            ->test(ViewKycDocument::class, ['record' => $current->getRouteKey()])
            ->callAction('approve')
            ->assertRedirect(ViewKycDocument::getUrl(['record' => $next]));

        $this->assertSame(KycVerificationStatus::Verified, $current->fresh()->status);
        $this->assertTrue(Activity::where('description', 'KYC approuvé')->exists());
    }

    public function test_a_missing_identity_file_is_announced_instead_of_a_blank_image(): void
    {
        Storage::fake('kyc');
        Storage::disk('kyc')->put('kyc/present.jpg', 'image');
        $document = $this->pendingKyc($this->account('+221770100010', ['first_name' => 'Fatou', 'last_name' => 'Ba']), [
            'front' => 'kyc/present.jpg', 'selfie' => 'kyc/absent.jpg',
        ]);

        Livewire::actingAs($this->user('super_admin'))
            ->test(ViewKycDocument::class, ['record' => $document->getRouteKey()])
            ->assertSee('Recto de la pièce de Fatou Ba')
            ->assertSee('Pièce indisponible');
    }

    public function test_support_is_told_who_decides_a_kyc_file(): void
    {
        $document = $this->pendingKyc($this->account('+221770100011'));

        Livewire::actingAs($this->user('support'))
            ->test(ViewKycDocument::class, ['record' => $document->getRouteKey()])
            ->assertActionHidden('approve')
            ->assertSee('réservée au super administrateur');
    }

    // --- Assurance -----------------------------------------------------------

    public function test_missing_attestation_mentions_are_announced_before_validating(): void
    {
        $account = $this->account('+221770100012');
        $policy = new InsurancePolicy([
            'insurance_type' => 'auto', 'duration_months' => 6, 'price_xof' => 25000,
            'plate_number' => 'DK5555AB', 'vehicle_usage' => 'personal',
            'horsepower' => 7, 'seats' => 5, 'age_bracket' => 'fiveToTen',
        ]);
        $policy->account_id = $account->id;
        $policy->status = InsurancePolicyStatus::Pending;
        $policy->purchase_transaction_id = $account->transactions()->create([
            'type' => TransactionType::InsurancePurchase, 'status' => TransactionStatus::Completed,
            'amount_xof' => -25000, 'reference' => 'INSUR-CRIT1',
        ])->id;
        $policy->save();

        Livewire::actingAs($this->user('super_admin'))
            ->test(ViewInsurancePolicy::class, ['record' => $policy->getRouteKey()])
            ->assertSee('Avant de valider')
            ->assertActionVisible('approve');
    }

    // --- Actions sensibles sur un compte -------------------------------------

    public function test_support_can_block_temporarily_but_not_permanently(): void
    {
        $account = $this->account('+221770100013');

        Livewire::actingAs($this->user('support'))
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->assertActionVisible('blockTemporarily')
            ->assertActionHidden('blockPermanently');
    }

    public function test_support_cannot_lift_a_permanent_block(): void
    {
        $account = $this->account('+221770100014');
        $account->forceFill(['blocked_at' => now(), 'block_reason' => 'Fraude'])->save();

        Livewire::actingAs($this->user('support'))
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->assertActionHidden('unblock');

        Livewire::actingAs($this->user('super_admin'))
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->assertActionVisible('unblock');
    }

    public function test_deleting_an_account_requires_typing_its_phone_number(): void
    {
        $account = $this->account('+221770100015');

        Livewire::actingAs($this->user('super_admin'))
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->callAction('delete', data: ['confirm_phone' => '770999999'])
            ->assertHasActionErrors(['confirm_phone']);

        $this->assertNotNull(Account::find($account->id));
    }

    public function test_changing_a_tier_requires_a_reason_recorded_in_the_audit_log(): void
    {
        $account = $this->account('+221770100016');
        $widget = Livewire::actingAs($this->user('super_admin'))
            ->test(AccountActionsWidget::class, ['record' => $account]);

        $widget->callAction('changeLimitTier', data: ['limit_tier' => 3, 'reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);
        $this->assertSame(1, $account->fresh()->limit_tier);

        $widget->callAction('changeLimitTier', data: ['limit_tier' => 3, 'reason' => 'Commerçant vérifié en agence']);
        $this->assertSame(3, $account->fresh()->limit_tier);
        $this->assertTrue(Activity::where('description', 'Palier changé : 1 → 3. Motif : Commerçant vérifié en agence')->exists());
    }

    public function test_the_limits_section_shows_current_usage(): void
    {
        $account = $this->account('+221770100017');
        $account->forceFill(['balance_xof' => 50000, 'limit_upgrade_requested_tier' => 2, 'limit_upgrade_requested_at' => now()])->save();

        Livewire::actingAs($this->user('support'))
            ->test(AccountActionsWidget::class, ['record' => $account])
            ->assertSee('Palier 1')
            ->assertSee("50\u{202F}000\u{00A0}F\u{00A0}CFA")
            ->assertSee('Le client demande le palier 2')
            ->assertSee('réservées au super administrateur');
    }

    public function test_renaming_a_verified_client_requires_a_reason(): void
    {
        $account = $this->account('+221770100018', ['first_name' => 'Moussa', 'last_name' => 'Diop', 'kyc_status' => 'verified']);

        Livewire::actingAs($this->user('super_admin'))
            ->test(EditAccount::class, ['record' => $account->getRouteKey()])
            ->fillForm(['last_name' => 'Diouf'])
            ->call('save')
            ->assertHasFormErrors(['name_change_reason' => 'required']);
        $this->assertSame('Diop', $account->fresh()->last_name);

        Livewire::actingAs($this->user('super_admin'))
            ->test(EditAccount::class, ['record' => $account->getRouteKey()])
            ->fillForm(['last_name' => 'Diouf', 'name_change_reason' => 'Faute de frappe à l\'inscription'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Diouf', $account->fresh()->last_name);
        $this->assertTrue(Activity::where('description', 'like', 'Nom corrigé.%')->exists());
    }

    // --- Tableau de bord -----------------------------------------------------

    public function test_the_dashboard_lists_every_queue_waiting_for_staff(): void
    {
        $this->account('+221770100019')->forceFill(['limit_upgrade_requested_tier' => 2, 'limit_upgrade_requested_at' => now()])->save();

        Livewire::actingAs($this->user('support'))
            ->test(PendingWorkStatsWidget::class)
            ->assertSee('Dossiers KYC')
            ->assertSee('Contrats d&#039;assurance', escape: false)
            ->assertSee('Déplafonnements')
            ->assertSee('Opérations en attente')
            ->assertSee('tableFilters', escape: false);
    }

    public function test_global_search_finds_a_client_by_phone_number(): void
    {
        $this->account('+221770100020', ['first_name' => 'Ndeye', 'last_name' => 'Fall']);

        $this->actingAs($this->user('support'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $results = Filament::getGlobalSearchProvider()->getResults('770100020');

        $this->assertNotNull($results);
        $this->assertStringContainsString('Ndeye Fall', $results->getCategories()->flatten()->map->title->implode(' '));
    }
}
