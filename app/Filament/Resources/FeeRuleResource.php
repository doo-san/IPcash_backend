<?php

namespace App\Filament\Resources;

use App\Enums\FeeScope;
use App\Enums\FeeType;
use App\Filament\Resources\FeeRuleResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Filament\Support\Xof;
use App\Models\FeeRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Remplace le taux de transfert P2P codé en dur côté Flutter (0,5 %) —
// paramètre le plus sensible du produit, voir la migration pour le détail.
class FeeRuleResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = FeeRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Frais';

    protected static ?string $navigationGroup = 'Tarifs';

    protected static ?string $modelLabel = 'règle de frais';

    protected static ?string $pluralModelLabel = 'frais';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Select::make('scope')
                ->label('Opération')
                // Pas de frais de dépôt : les dépôts sont toujours gratuits.
                ->options(collect(FeeScope::cases())
                    ->reject(fn (FeeScope $c) => $c === FeeScope::CashIn)
                    ->mapWithKeys(fn (FeeScope $c) => [$c->value => $c->label()])
                    ->all())
                ->notIn([FeeScope::CashIn->value])
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('type')
                ->label('Type')
                ->options(['percent' => 'Pourcentage', 'fixed' => 'Montant fixe'])
                ->required()
                ->live(),
            // Stocké en points de base (`value` = centièmes de %, voir
            // `FeeRule::feeFor()` — `intdiv($amount * $value, 10000)`),
            // mais saisi ici en pourcentage normal (1 = 1 %) : conversion
            // aller-retour via dehydrateStateUsing/formatStateUsing plutôt
            // que de changer la colonne, pour ne rien casser côté calcul
            // ni des données déjà enregistrées.
            Forms\Components\TextInput::make('value')
                ->label(fn (Forms\Get $get) => $get('type') === 'percent'
                    ? 'Taux (%)'
                    : 'Montant (XOF)')
                ->numeric()
                ->step(fn (Forms\Get $get) => $get('type') === 'percent' ? 0.01 : 1)
                ->required()
                ->formatStateUsing(fn ($state, Forms\Get $get) => $get('type') === 'percent' && $state !== null
                    ? $state / 100
                    : $state)
                ->dehydrateStateUsing(fn ($state, Forms\Get $get) => $get('type') === 'percent'
                    ? (int) round(((float) $state) * 100)
                    : (int) $state),
            Forms\Components\TextInput::make('min_fee_xof')
                ->label('Frais minimum (XOF)')
                ->numeric(),
            Forms\Components\TextInput::make('max_fee_xof')
                ->label('Frais maximum (XOF)')
                ->numeric(),
            Forms\Components\Toggle::make('is_active')
                ->label('Actif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('scope')
                    ->label('Opération')
                    ->badge()
                    ->formatStateUsing(fn (FeeScope $state) => $state->label())
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Type'),
                Tables\Columns\TextColumn::make('value')
                    ->label('Valeur')
                    ->formatStateUsing(fn (FeeRule $record) => $record->type === FeeType::Percent
                        ? Xof::basisPoints($record->value)
                        : Xof::format($record->value)),
                Tables\Columns\IconColumn::make('is_active')->label('Actif')->boolean(),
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
            'index' => Pages\ListFeeRules::route('/'),
            'create' => Pages\CreateFeeRule::route('/create'),
            'edit' => Pages\EditFeeRule::route('/{record}/edit'),
        ];
    }

    // Les frais s'appliquent à tous les clients : modification réservée à
    // `super_admin` (voir `RoleSeeder`/`User::canAccessPanel()`) — `support`
    // ne voit la grille qu'en lecture.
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
