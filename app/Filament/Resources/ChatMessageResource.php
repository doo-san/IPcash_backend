<?php

namespace App\Filament\Resources;

use App\Enums\ChatRole;
use App\Filament\Resources\ChatMessageResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Models\ChatMessage;
use Filament\Forms;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

// Historique de l'assistant support — pas de saisie libre d'une nouvelle
// conversation (`canCreate() = false`), mais un staff peut répondre dans
// un fil existant (action « Répondre », toujours rattachée au même
// compte que le message cliqué). Suppression possible au cas par cas pour
// une purge à la demande d'un client.
class ChatMessageResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = ChatMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = "Historique de l'assistant";

    protected static ?string $navigationGroup = 'Support';

    protected static ?string $modelLabel = "message de l'assistant";

    protected static ?string $pluralModelLabel = "historique de l'assistant";

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('account.phone_number')
                    ->label('Client')
                    ->searchable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Auteur')
                    ->badge()
                    ->color(fn (ChatRole $state) => $state === ChatRole::Assistant ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('text')
                    ->label('Message')
                    ->limit(80)
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('reply')
                    ->label('Répondre')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('primary')
                    ->form([
                        Forms\Components\Textarea::make('text')
                            ->label('Réponse')
                            ->required(),
                    ])
                    ->action(function (ChatMessage $record, array $data) {
                        $record->account->chatMessages()->create([
                            'role' => ChatRole::Assistant,
                            'text' => $data['text'],
                        ]);

                        Notification::make()->title('Réponse envoyée')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
                    TextEntry::make('role')->label('Auteur')->badge(),
                    TextEntry::make('created_at')->label('Envoyé le')->dateTime('d/m/Y H:i'),
                    TextEntry::make('text')->label('Message')->columnSpanFull()->prose(),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatMessages::route('/'),
            'view' => Pages\ViewChatMessage::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
