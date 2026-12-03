<?php

namespace Tests\Feature;

use App\Filament\Pages\PispiReconciliationPage;
use App\Filament\Resources\TransactionResource;
use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Filament\Resources\TransactionResource\Pages\ViewTransaction;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Pispi\PispiReconciliation;
use App\Services\Pispi\PispiStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Suivi et rapprochement PI-SPI dans le back-office. Les identifiants
// commencent par TEST : aucun n'est un vrai end2endId (préfixe E + pays).
class AdminPispiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->staff('super_admin');
        $this->account = Account::create(['phone_number' => '+221770000001']);
        $this->account->balance_xof = 50000;
        $this->account->save();
    }

    private function staff(string $role): User
    {
        return tap(User::factory()->create(), fn ($user) => $user->assignRole(Role::findOrCreate($role)));
    }

    /** @param array<string, mixed> $attributes */
    private function transaction(string $reference, array $attributes = []): Transaction
    {
        $transaction = $this->account->transactions()->make($attributes + [
            'type' => 'pispiTransferOut',
            'status' => 'completed',
            'amount_xof' => -5000,
            'reference' => $reference,
            'pispi_end_to_end_id' => "TEST-{$reference}",
        ]);
        $transaction->created_at = $attributes['created_at'] ?? now()->subDay();
        $transaction->save();

        return $transaction;
    }

    public function test_a_transaction_is_found_by_any_of_its_references(): void
    {
        $wanted = $this->transaction('A1', ['pispi_tx_id' => 'CAISSE77', 'provider_reference' => 'pt-123']);
        $other = $this->transaction('B2');

        foreach (['A1', 'TEST-A1', 'CAISSE77', 'pt-123'] as $search) {
            Livewire::actingAs($this->admin)->test(ListTransactions::class)
                ->searchTable($search)
                ->assertCanSeeTableRecords([$wanted])
                ->assertCanNotSeeTableRecords([$other]);
        }
        $this->actingAs($this->admin);
        $this->assertCount(1, TransactionResource::getGlobalSearchResults('TEST-A1'));
    }

    public function test_tabs_isolate_pispi_and_unanswered_operations(): void
    {
        $done = $this->transaction('A1');
        $recent = $this->transaction('A2', ['status' => 'pending', 'created_at' => now()->subSeconds(20)]);
        $overdue = $this->transaction('A3', ['status' => 'pending', 'created_at' => now()->subMinutes(5)]);
        $internal = $this->transaction('A4', ['type' => 'transferOut', 'status' => 'pending']);

        Livewire::actingAs($this->admin)->test(ListTransactions::class)
            ->assertCanSeeTableRecords([$done, $recent, $overdue, $internal])
            ->set('activeTab', 'pispi')
            ->assertCanSeeTableRecords([$done, $recent, $overdue])
            ->assertCanNotSeeTableRecords([$internal])
            ->set('activeTab', 'pispi_overdue')
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$done, $recent, $internal]);
    }

    public function test_the_detail_shows_pispi_tracking_only_for_pispi(): void
    {
        $pispi = $this->transaction('A1', ['counterparty_participant_name' => 'Banque de test', 'counterparty_country_code' => 'CI']);
        $internal = $this->transaction('A2', ['type' => 'transferOut']);

        $this->actingAs($this->admin)->get("/admin/transactions/{$pispi->id}")
            ->assertOk()->assertSee('TEST-A1')->assertSee('Banque de test')->assertSee('end2endId')
            ->assertDontSee('opération interne à IPCash');
        $this->actingAs($this->admin)->get("/admin/transactions/{$internal->id}")
            ->assertOk()->assertDontSee('end2endId')->assertSee('opération interne à IPCash');
    }

    // Les fonds sont déjà chez l'autre participant : inverser créerait de l'argent.
    public function test_a_confirmed_pispi_operation_can_never_be_reversed_by_hand(): void
    {
        foreach (['pispiTransferOut', 'pispiTransferIn', 'pispiReturnOut', 'pispiReturnIn'] as $type) {
            $pispi = $this->transaction($type, ['type' => $type]);
            Livewire::actingAs($this->admin)->test(ListTransactions::class)
                ->assertTableActionHidden('reverse', $pispi);
            Livewire::actingAs($this->admin)->test(ViewTransaction::class, ['record' => $pispi->id])
                ->assertActionHidden('reverse');
        }
        $internal = $this->transaction('A2', ['type' => 'transferOut']);
        Livewire::actingAs($this->admin)->test(ListTransactions::class)
            ->assertTableActionVisible('reverse', $internal);
        $this->assertSame(50000, $this->account->fresh()->balance_xof);
    }

    public function test_the_statement_reader_accepts_both_separators_and_refuses_a_partial_file(): void
    {
        $expected = [['endToEndId' => 'TEST-A1', 'amountXof' => 5000, 'status' => 'IRREVOCABLE']];
        $this->assertSame($expected, PispiStatement::parse("\xEF\xBB\xBFstatut;end2endId;montant\r\nIRREVOCABLE;TEST-A1;5000\r\n"));
        $this->assertSame($expected, PispiStatement::parse("end2endId,txId,montant,statut\n\"TEST-A1\",X,5000,irrevocable\n"));

        foreach ([
            '' => 'colonnes',
            "end2endId;montant\nTEST-A1;5000" => 'colonnes',
            "end2endId;montant;statut\n" => 'aucune opération',
            "end2endId;montant;statut\nTEST-A1;5000;IRREVOCABLE\nTEST-A2;50,5;IRREVOCABLE" => 'Ligne 3',
            "end2endId;montant;statut\nTEST-A1;-5000;IRREVOCABLE" => 'Ligne 2',
            "end2endId;montant;statut\nTEST-A1;5000;PAYE" => 'Ligne 2',
            "end2endId;montant;statut\n;5000;IRREVOCABLE" => 'Ligne 2',
        ] as $csv => $message) {
            try {
                PispiStatement::parse($csv);
                $this->fail("Fichier accepté à tort : {$csv}");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($message, $exception->getMessage());
            }
        }
    }

    public function test_reconciliation_finds_every_kind_of_difference_and_changes_nothing(): void
    {
        $this->transaction('OK');
        $this->transaction('REJETEE', ['status' => 'failed']);
        $this->transaction('MONTANT');
        $this->transaction('STATUT', ['status' => 'pending']);
        $this->transaction('OUBLI');
        $this->transaction('SANS-ID', ['pispi_end_to_end_id' => null]);
        // Hors sujet : jamais partie, hors période, ou pas PI-SPI.
        $this->transaction('JAMAIS-PARTIE', ['status' => 'failed', 'pispi_end_to_end_id' => null]);
        $this->transaction('ANCIENNE', ['created_at' => now()->subDays(10)]);
        $this->transaction('INTERNE', ['type' => 'transferOut']);
        $before = Transaction::orderBy('id')->get()->toArray();

        $row = fn (string $id, int $amount, string $status) => ['endToEndId' => "TEST-{$id}", 'amountXof' => $amount, 'status' => $status];
        $result = app(PispiReconciliation::class)->compare([
            $row('OK', 5000, 'IRREVOCABLE'),
            $row('REJETEE', 5000, 'REJETE'),
            $row('MONTANT', 4000, 'IRREVOCABLE'),
            $row('STATUT', 5000, 'IRREVOCABLE'),
            $row('INCONNUE', 900, 'IRREVOCABLE'),
        ], now()->subDay(), now()->subDay());

        $this->assertSame(2, $result['matched']);
        $this->assertEqualsCanonicalizing([
            'TEST-MONTANT' => PispiReconciliation::AMOUNT,
            'TEST-STATUT' => PispiReconciliation::STATUS,
            'TEST-INCONNUE' => PispiReconciliation::MISSING_IN_LEDGER,
            'TEST-OUBLI' => PispiReconciliation::MISSING_IN_STATEMENT,
            'SANS-ID' => PispiReconciliation::MISSING_IN_STATEMENT,
        ], array_column($result['differences'], 'kind', 'reference'));
        $this->assertCount(5, $result['differences']);
        $this->assertSame($before, Transaction::orderBy('id')->get()->toArray());
        $this->assertSame(50000, $this->account->fresh()->balance_xof);
    }

    public function test_both_ends_at_ipcash_must_agree_with_the_statement(): void
    {
        $this->transaction('OUT', ['pispi_end_to_end_id' => 'TEST-X']);
        $this->transaction('IN', ['type' => 'pispiTransferIn', 'amount_xof' => 5000, 'status' => 'pending', 'pispi_end_to_end_id' => 'TEST-X']);

        $result = app(PispiReconciliation::class)->compare(
            [['endToEndId' => 'TEST-X', 'amountXof' => 5000, 'status' => 'IRREVOCABLE']],
            now()->subDay(),
            now()->subDay(),
        );

        $this->assertSame(0, $result['matched']);
        $this->assertSame([PispiReconciliation::STATUS], array_column($result['differences'], 'kind'));
    }

    public function test_the_reconciliation_page_compares_an_uploaded_file(): void
    {
        $this->transaction('A1');
        $page = Livewire::actingAs($this->admin)->test(PispiReconciliationPage::class);

        $page->fillForm(['statement' => UploadedFile::fake()->createWithContent('releve.csv', "end2endId;montant;statut\nTEST-A1;abc;IRREVOCABLE")])
            ->call('compare')
            ->assertHasErrors('data.statement')
            ->assertSet('result', null);

        $page->fillForm(['statement' => UploadedFile::fake()->createWithContent('releve.csv', "end2endId;montant;statut\nTEST-A1;5000;IRREVOCABLE\nTEST-Z9;100;IRREVOCABLE")])
            ->call('compare')
            ->assertHasNoErrors()
            ->assertSee('Opérations concordantes : 1')
            ->assertSee(PispiReconciliation::MISSING_IN_LEDGER)
            ->assertSee('TEST-Z9');
    }

    public function test_only_a_super_admin_reaches_the_reconciliation(): void
    {
        $this->actingAs($this->admin)->get('/admin/pispi-reconciliation')->assertOk();
        $this->actingAs($this->staff('support'))->get('/admin/pispi-reconciliation')->assertForbidden();
    }
}
