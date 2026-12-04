<?php

namespace App\Filament\Resources\TransportLineResource\RelationManagers;

use App\Models\TransportStation;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

// Gares de la ligne, dans l'ordre du trajet. La zone sert au calcul du prix :
// pour un tarif unique, laisser toutes les gares en zone 1. Actions
// personnalisées plutôt que Create/Edit/DeleteAction : Filament masque ces
// dernières dans un RelationManager sans Policy (voir PlansRelationManager).
class StationsRelationManager extends RelationManager
{
    protected static string $relationship = 'stations';

    protected static ?string $title = 'Gares';

    protected function stationForm(): array
    {
        return [
            Forms\Components\TextInput::make('name')
                ->label('Nom de la gare')
                ->required()
                ->maxLength(120),
            Forms\Components\TextInput::make('zone')
                ->label('Zone tarifaire')
                ->helperText('Tarif unique : laisser 1 pour toutes les gares.')
                ->numeric()
                ->minValue(1)
                ->maxValue(99)
                ->default(1)
                ->required(),
            Forms\Components\TextInput::make('position')
                ->label('Ordre sur la ligne')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
            Forms\Components\Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')->label('Ordre')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Gare')->searchable(),
                Tables\Columns\TextColumn::make('zone')->label('Zone')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('create')
                    ->label('Ajouter une gare')
                    ->icon('heroicon-o-plus')
                    ->form($this->stationForm())
                    ->action(function (array $data) {
                        $this->getOwnerRecord()->stations()->create($data);
                        Notification::make()->title('Gare ajoutée')->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Modifier')
                    ->icon('heroicon-o-pencil')
                    ->form($this->stationForm())
                    ->fillForm(fn (TransportStation $record) => $record->only(['name', 'zone', 'position', 'is_active']))
                    ->action(function (TransportStation $record, array $data) {
                        $record->update($data);
                        Notification::make()->title('Gare mise à jour')->success()->send();
                    }),
                Tables\Actions\Action::make('delete')
                    ->label('Supprimer')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (TransportStation $record) {
                        $record->delete();
                        Notification::make()->title('Gare supprimée')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
