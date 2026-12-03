<?php

namespace App\Filament\Pages;

use App\Services\Pispi\PispiReconciliation;
use App\Services\Pispi\PispiStatement;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Attributes\Locked;

// Rapprochement PI-SPI : le relevé du participant est comparé au grand livre.
// Rien n'est modifié ni conservé, le fichier est supprimé après lecture.
class PispiReconciliationPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Rapprochement PI-SPI';

    protected static ?string $navigationGroup = 'Argent';

    protected static ?int $navigationSort = 11;

    protected static ?string $title = 'Rapprochement PI-SPI';

    protected static ?string $slug = 'pispi-reconciliation';

    protected static string $view = 'filament.pages.pispi-reconciliation';

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var array{matched: int, differences: array<int, array<string, string|null>>}|null */
    #[Locked]
    public ?array $result = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public function mount(): void
    {
        $yesterday = now()->subDay()->toDateString();
        $this->form->fill(['from' => $yesterday, 'until' => $yesterday]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Section::make('Relevé du participant')
                ->description('Fichier CSV avec les colonnes end2endId, montant et statut. Les montants sont en francs, sans décimale. Aucune opération n\'est modifiée et le fichier n\'est pas conservé.')
                ->columns(2)
                ->schema([
                    DatePicker::make('from')->label('Du')->required()->maxDate(now()),
                    DatePicker::make('until')->label('Au')->required()->afterOrEqual('from')->maxDate(now()),
                    FileUpload::make('statement')
                        ->label('Fichier CSV')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /** @return array<int, Action> */
    public function getFormActions(): array
    {
        return [Action::make('compare')->label('Comparer')->submit('compare')];
    }

    public function compare(PispiReconciliation $reconciliation): void
    {
        $this->result = null;
        $state = $this->form->getState();
        $csv = (string) $state['statement']->get();
        $state['statement']->delete();
        // Le champ est vidé tout de suite : le fichier lu n'existe plus.
        $this->form->fill(['from' => $state['from'], 'until' => $state['until']]);

        try {
            $rows = PispiStatement::parse($csv);
        } catch (InvalidArgumentException $exception) {
            $this->addError('data.statement', $exception->getMessage());

            return;
        }

        $this->result = $reconciliation->compare(
            $rows,
            Carbon::parse($state['from']),
            Carbon::parse($state['until']),
        );
    }
}
