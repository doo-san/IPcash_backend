<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExchangeRateResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Models\ExchangeRate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Modifier un taux ici a un effet réel et immédiat : l'app le lit via
// GET /exchange-rates (ForeignBalanceController::exchangeRates()) pour
// l'aperçu de conversion IPchange, et convertFromXof()/convertToXof()
// appliquent ce même taux pour de vrai côté `ForeignBalance` — seule
// exception à la règle 1 de CLAUDE.md (solde réel en devise étrangère).
// Ailleurs dans l'app, `DisplayCurrency` reste un taux fixe purement
// indicatif, sans lien avec cette table.
class ExchangeRateResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = ExchangeRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationLabel = 'Taux de change';

    protected static ?string $navigationGroup = 'Tarifs';

    protected static ?string $modelLabel = 'taux de change';

    protected static ?string $pluralModelLabel = 'taux de change';

    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\TextInput::make('currency_code')
                ->label('Code devise (ISO)')
                ->placeholder('EUR')
                ->maxLength(3)
                ->required()
                ->unique(ignoreRecord: true)
                ->disabled(fn (string $operation) => $operation === 'edit'),
            Forms\Components\TextInput::make('name')
                ->label('Nom')
                ->required(),
            Forms\Components\TextInput::make('flag')
                ->label('Drapeau (emoji)'),
            Forms\Components\TextInput::make('rate_to_xof')
                ->label('Taux vers XOF (1 unité = X XOF)')
                ->numeric()
                ->step('0.0001')
                ->required(),
            Forms\Components\Toggle::make('is_pegged_to_xof')
                ->label('Arrimée au XOF (parité fixe)')
                ->helperText('Vrai pour le XOF lui-même et le XAF — aucune conversion à afficher.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('currency_code')->label('Code'),
                Tables\Columns\TextColumn::make('flag')->label(''),
                Tables\Columns\TextColumn::make('name')->label('Nom')->searchable(),
                Tables\Columns\TextColumn::make('rate_to_xof')
                    ->label('Taux vers XOF')
                    ->numeric(decimalPlaces: 4, decimalSeparator: ',', thousandsSeparator: "\u{202F}")
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_pegged_to_xof')
                    ->label('Arrimée')
                    ->boolean(),
                // Un taux non arrimé qui n'a pas bougé depuis plus d'une
                // semaine est signalé : il sert à convertir de l'argent réel.
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour')
                    ->dateTime('d/m/Y H:i')
                    ->description(fn (ExchangeRate $record) => ! $record->is_pegged_to_xof && $record->updated_at->lt(now()->subWeek())
                        ? 'À vérifier : '.$record->updated_at->diffForHumans()
                        : null)
                    ->color(fn (ExchangeRate $record) => ! $record->is_pegged_to_xof && $record->updated_at->lt(now()->subWeek())
                        ? 'warning'
                        : null)
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            // Pas de suppression groupée : ces réglages fixent des prix, des
            // taux ou des textes légaux ; on les retire un par un.
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExchangeRates::route('/'),
            'create' => Pages\CreateExchangeRate::route('/create'),
            'edit' => Pages\EditExchangeRate::route('/{record}/edit'),
        ];
    }

    // Taux utilisés pour toute conversion réelle de solde (IPchange) :
    // modification réservée à `super_admin` — `support` ne voit la liste
    // qu'en lecture.
    public static function canCreate(): bool
    {
        return auth()->user()->isSuperAdmin();
    }

    public static function canEdit($record): bool
    {
        return auth()->user()->isSuperAdmin();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()->isSuperAdmin();
    }
}
