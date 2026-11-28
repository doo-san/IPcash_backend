<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PocketResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Filament\Support\Xof;
use App\Models\Pocket;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Miroir de `Pocket` côté Flutter — sous-comptes d'épargne. Lecture seule
// comme `ForeignBalance`/`Transaction` (solde réel en XOF), avec une action
// « Débloquer » dédiée plutôt qu'un champ `locked_until` éditable en libre.
class PocketResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = Pocket::class;

    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationLabel = 'Poches d\'épargne';

    protected static ?string $navigationGroup = 'Argent';

    protected static ?string $modelLabel = "poche d'épargne";

    protected static ?string $pluralModelLabel = "poches d'épargne";

    protected static ?int $navigationSort = 30;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('account.phone_number')->label('Client')->searchable(),
                Tables\Columns\TextColumn::make('name')->label('Nom')->searchable(),
                Tables\Columns\TextColumn::make('balance_xof')
                    ->label('Solde')
                    ->formatStateUsing(fn (int $state) => Xof::format($state))
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_locked')
                    ->label('Bloquée')
                    ->boolean()
                    ->state(fn (Pocket $record) => $record->isLocked()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('unlock')
                    ->label('Débloquer')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->visible(fn (Pocket $record) => $record->isLocked())
                    ->requiresConfirmation()
                    ->action(function (Pocket $record) {
                        $record->locked_until = null;
                        $record->save();
                        Notification::make()->title('Poche débloquée')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make()
                ->columns(3)
                ->schema([
                    TextEntry::make('account.phone_number')
                        ->label('Client')
                        ->state(fn ($record) => $record->account?->displayPhoneNumber())
                        ->url(fn ($record) => $record->account_id
                            ? AccountResource::getUrl('view', ['record' => $record->account_id])
                            : null)
                        ->color('primary'),
                    TextEntry::make('account_name')
                        ->label('Nom du client')
                        ->state(fn ($record) => $record->account?->fullName())
                        ->placeholder('—'),
                    TextEntry::make('name')->label('Nom de la poche'),
                    TextEntry::make('balance_xof')
                        ->label('Solde')
                        ->formatStateUsing(fn (int $state) => Xof::format($state))
                        ->weight('bold'),
                    TextEntry::make('locked_until')
                        ->label('Bloquée jusqu\'au')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('Non bloquée'),
                    TextEntry::make('created_at')->label('Créée le')->dateTime('d/m/Y H:i'),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPockets::route('/'),
            'view' => Pages\ViewPocket::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
