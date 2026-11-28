<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use Filament\Facades\Filament;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

// Journal d'audit — exigence produit : « toute modification doit avoir une
// traçabilité ». Alimenté automatiquement par `LogsAdminActivity` (voir
// app/Models/Concerns/LogsAdminActivity.php) sur chaque création/
// modification/suppression effectuée depuis ce panneau admin — jamais
// depuis l'API mobile. Ressource strictement en lecture seule : un journal
// d'audit qui peut être modifié ou effacé par ceux qu'il est censé
// surveiller ne prouve plus rien.
class ActivityLogResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = "Journal d'audit";

    protected static ?string $navigationGroup = 'Audit';

    protected static ?string $modelLabel = "entrée d'audit";

    protected static ?string $pluralModelLabel = "Journal d'audit";

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Quand')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('causer.name')
                    ->label('Qui')
                    ->state(fn (Activity $record) => $record->causer?->name ?? $record->causer?->phone_number ?? 'Système')
                    ->searchable(),
                Tables\Columns\TextColumn::make('event')
                    ->label('Action')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => static::eventLabel($state))
                    ->color(fn (?string $state) => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Sur quoi')
                    ->formatStateUsing(fn (?string $state) => static::subjectLabel($state)),
                Tables\Columns\TextColumn::make('subject_id')
                    ->label('Identifiant')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                // Décision métier (« KYC approuvé », « Palier changé… ») ;
                // vide pour une simple modification de formulaire.
                Tables\Columns\TextColumn::make('description')
                    ->label('Détail')
                    ->formatStateUsing(fn (?string $state) => in_array($state, ['created', 'updated', 'deleted'], true) ? null : $state)
                    ->placeholder('—')
                    ->wrap()
                    ->limit(120),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')
                    ->label('Action')
                    ->options([
                        'created' => 'Création',
                        'updated' => 'Modification',
                        'deleted' => 'Suppression',
                    ]),
                Tables\Filters\SelectFilter::make('subject_type')
                    ->label('Ressource')
                    ->options(fn () => Activity::query()
                        ->whereNotNull('subject_type')
                        ->distinct()
                        ->pluck('subject_type', 'subject_type')
                        ->mapWithKeys(fn ($type) => [$type => static::subjectLabel($type)])
                        ->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('created_at')->label('Quand')->dateTime('d/m/Y H:i:s'),
            TextEntry::make('causer.name')
                ->label('Qui')
                ->state(fn (Activity $record) => $record->causer?->name ?? $record->causer?->phone_number ?? 'Système'),
            TextEntry::make('event')->label('Action')->formatStateUsing(fn (?string $state) => static::eventLabel($state)),
            TextEntry::make('description')
                ->label('Détail')
                ->visible(fn (Activity $record) => ! in_array($record->description, ['created', 'updated', 'deleted'], true)),
            TextEntry::make('subject_type')->label('Ressource')->formatStateUsing(fn (?string $state) => static::subjectLabel($state)),
            TextEntry::make('subject_id')->label('Référence')->copyable(),
            KeyValueEntry::make('properties.attributes')->label('État / changements')->columnSpanFull(),
            KeyValueEntry::make('properties.old')->label('Valeurs précédentes')->columnSpanFull()
                ->visible(fn (Activity $record) => filled($record->properties['old'] ?? null)),
        ]);
    }

    public static function eventLabel(?string $event): string
    {
        return match ($event) {
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            default => $event ?? '—',
        };
    }

    // « Compte client » plutôt que « Account » : libellé de la ressource
    // admin du modèle quand elle existe.
    public static function subjectLabel(?string $type): string
    {
        if ($type === null) {
            return '—';
        }

        $resource = Filament::getModelResource($type);

        return $resource ? $resource::getTitleCaseModelLabel() : class_basename($type);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }
}
