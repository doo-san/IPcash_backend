<?php

namespace App\Filament\Resources\TransportLineResource\RelationManagers;

use App\Filament\Support\Xof;
use App\Models\TransportFare;
use Closure;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

// Tarifs de la ligne : un prix par classe et par nombre de zones parcourues
// (gares de départ et d'arrivée comprises). Seuls les prix saisis ici sont
// proposés dans l'app : un trajet sans tarif ne peut pas être acheté.
class FaresRelationManager extends RelationManager
{
    protected static string $relationship = 'fares';

    protected static ?string $title = 'Tarifs';

    protected function fareForm(?TransportFare $editing = null): array
    {
        return [
            Forms\Components\TextInput::make('ticket_class')
                ->label('Code de la classe')
                ->helperText('Identifiant technique, ex. "standard", "first".')
                ->required()
                ->maxLength(50)
                ->regex('/^[A-Za-z0-9_-]+$/'),
            Forms\Components\TextInput::make('class_label')
                ->label('Libellé affiché')
                ->helperText('Ex. "2e classe", "1re classe", "Ticket unique".')
                ->required()
                ->maxLength(60),
            Forms\Components\TextInput::make('zones')
                ->label('Nombre de zones parcourues')
                ->numeric()
                ->minValue(1)
                ->maxValue(99)
                ->default(1)
                ->required()
                ->rule(fn (Forms\Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get, $editing) {
                    $exists = $this->getOwnerRecord()->fares()
                        ->where('ticket_class', $get('ticket_class'))
                        ->where('zones', (int) $value)
                        ->when($editing, fn ($query) => $query->whereKeyNot($editing->getKey()))
                        ->exists();
                    if ($exists) {
                        $fail('Un tarif existe déjà pour cette classe et ce nombre de zones.');
                    }
                }),
            Forms\Components\TextInput::make('price_xof')
                ->label('Prix d\'un billet (XOF)')
                ->numeric()
                ->minValue(1)
                ->required(),
            Forms\Components\Toggle::make('is_active')
                ->label('Actif')
                ->default(true),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('class_label')
            ->defaultSort('zones')
            ->columns([
                Tables\Columns\TextColumn::make('class_label')->label('Classe')->searchable(),
                Tables\Columns\TextColumn::make('zones')->label('Zones')->sortable(),
                Tables\Columns\TextColumn::make('price_xof')
                    ->label('Prix')
                    ->formatStateUsing(fn (int $state) => Xof::format($state))
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('create')
                    ->label('Ajouter un tarif')
                    ->icon('heroicon-o-plus')
                    ->form($this->fareForm())
                    ->action(function (array $data) {
                        $this->getOwnerRecord()->fares()->create($data);
                        Notification::make()->title('Tarif créé')->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Modifier')
                    ->icon('heroicon-o-pencil')
                    ->form(fn (TransportFare $record) => $this->fareForm($record))
                    ->fillForm(fn (TransportFare $record) => $record->only(['ticket_class', 'class_label', 'zones', 'price_xof', 'is_active']))
                    ->action(function (TransportFare $record, array $data) {
                        $record->update($data);
                        Notification::make()->title('Tarif mis à jour')->success()->send();
                    }),
                Tables\Actions\Action::make('delete')
                    ->label('Supprimer')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (TransportFare $record) {
                        $record->delete();
                        Notification::make()->title('Tarif supprimé')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
