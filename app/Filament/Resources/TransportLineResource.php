<?php

namespace App\Filament\Resources;

use App\Enums\TransportOperator;
use App\Filament\Resources\TransportLineResource\Pages;
use App\Filament\Resources\TransportLineResource\RelationManagers;
use App\Filament\Support\FrenchResourceLabels;
use App\Models\TransportLine;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Lignes SunuBRT et TER, avec leurs gares et leurs tarifs sur la même fiche.
// L'app ne lit que ce catalogue : aucune ligne, gare ou tarif n'est inventé.
// Aucun logo d'opérateur tant qu'aucun accord ne l'autorise.
class TransportLineResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = TransportLine::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Transport (SunuBRT, TER)';

    protected static ?string $navigationGroup = 'Partenaires';

    protected static ?string $modelLabel = 'ligne de transport';

    protected static ?string $pluralModelLabel = 'lignes de transport';

    protected static ?int $navigationSort = 45;

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Select::make('operator')
                ->label('Réseau')
                ->options(TransportOperator::class)
                ->required(),
            Forms\Components\TextInput::make('name')
                ->label('Nom de la ligne')
                ->required()
                ->maxLength(120),
            Forms\Components\Textarea::make('notice')
                ->label('Message affiché à l\'achat')
                ->helperText('Ex. la durée de validité des tickets, telle que l\'opérateur la communique. Laisser vide si aucune.')
                ->maxLength(300)
                ->rows(2)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('position')
                ->label('Ordre d\'affichage')
                ->numeric()
                ->minValue(0)
                ->default(0),
            Forms\Components\Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('operator')->label('Réseau')->badge(),
                Tables\Columns\TextColumn::make('name')->label('Ligne')->searchable(),
                Tables\Columns\TextColumn::make('stations_count')->label('Gares')->counts('stations'),
                Tables\Columns\TextColumn::make('fares_count')->label('Tarifs')->counts('fares'),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StationsRelationManager::class,
            RelationManagers\FaresRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransportLines::route('/'),
            'create' => Pages\CreateTransportLine::route('/create'),
            'edit' => Pages\EditTransportLine::route('/{record}/edit'),
        ];
    }
}
