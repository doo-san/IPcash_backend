<?php

namespace App\Filament\Resources;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\InsufficientFundsException;
use App\Filament\Resources\TransactionResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Filament\Support\Xof;
use App\Models\Account;
use App\Models\Transaction;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Ledger immuable — aucune création/édition/suppression depuis l'admin
// (chaque écriture vient toujours d'une opération API, jamais d'une saisie
// manuelle). Utile pour le support et l'audit uniquement.
class TransactionResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Transactions';

    protected static ?string $navigationGroup = 'Argent';

    protected static ?string $modelLabel = 'transaction';

    protected static ?string $pluralModelLabel = 'transactions';

    protected static ?int $navigationSort = 10;

    public static function getRecordTitle(?Model $record): string
    {
        return $record?->reference ?? 'Transaction';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'provider_reference', 'pispi_end_to_end_id', 'pispi_tx_id'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return 'Transaction '.$record->reference;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Client' => $record->account?->displayPhoneNumber() ?? '—', 'Montant' => Xof::format($record->amount_xof, signed: true), 'Statut' => $record->status->getLabel()];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('account.phone_number')
                    ->label('Client')
                    ->description(fn (Transaction $record) => $record->account?->fullName())
                    ->url(fn (Transaction $record) => $record->account_id
                        ? AccountResource::getUrl('view', ['record' => $record->account_id])
                        : null)
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                Tables\Columns\TextColumn::make('amount_xof')
                    ->label('Montant')
                    ->formatStateUsing(fn (int $state) => Xof::format($state, signed: true))
                    ->color(fn (int $state) => $state >= 0 ? 'success' : 'danger')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Référence')
                    ->description(fn (Transaction $record) => $record->pispi_end_to_end_id)
                    ->searchable(['reference', 'provider_reference', 'pispi_end_to_end_id', 'pispi_tx_id'])
                    ->copyable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Type')
                    ->options(TransactionType::class),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options(TransactionStatus::class),
            ])
            ->emptyStateHeading('Aucune opération')
            ->emptyStateDescription('Aucune opération ne correspond à ces filtres.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->actions([
                Tables\Actions\ViewAction::make(),
                static::resolveAction(Tables\Actions\Action::class),
                static::reverseAction(Tables\Actions\Action::class),
            ])
            ->bulkActions([]);
    }

    // Fiche d'une opération : tout ce dont le staff a besoin avant de la
    // résoudre ou de l'inverser, et pour répondre à un client au téléphone.
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Opération')
                ->columns(3)
                ->schema([
                    TextEntry::make('amount_xof')
                        ->label('Montant')
                        ->formatStateUsing(fn (int $state) => Xof::format($state, signed: true))
                        ->color(fn (int $state) => $state >= 0 ? 'success' : 'danger')
                        ->size(TextEntry\TextEntrySize::Large)
                        ->weight('bold'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('type')->label('Type')->badge()->color('gray'),
                    TextEntry::make('fee_xof')
                        ->label('Frais')
                        ->formatStateUsing(fn (int $state) => Xof::format($state)),
                    TextEntry::make('reference')->label('Référence')->copyable()->placeholder('—'),
                    TextEntry::make('provider_reference')
                        ->label('Référence opérateur')
                        ->copyable()
                        ->placeholder(fn (Transaction $record) => $record->type->isPispi()
                            ? '—'
                            : 'Aucune (opération interne à IPCash)'),
                    TextEntry::make('created_at')->label('Créée le')->dateTime('d/m/Y H:i:s'),
                    TextEntry::make('updated_at')->label('Dernier changement')->dateTime('d/m/Y H:i:s'),
                    TextEntry::make('failure_reason')
                        ->label(fn (Transaction $record) => $record->status === TransactionStatus::Reversed
                            ? 'Motif de l\'inversion'
                            : 'Raison de l\'échec')
                        ->color('danger')
                        ->columnSpanFull()
                        ->visible(fn (Transaction $record) => filled($record->failure_reason)),
                ]),
            Section::make('Client')
                ->columns(3)
                ->schema([
                    TextEntry::make('account.phone_number')
                        ->label('Téléphone')
                        ->state(fn (Transaction $record) => $record->account?->displayPhoneNumber())
                        ->url(fn (Transaction $record) => $record->account_id
                            ? AccountResource::getUrl('view', ['record' => $record->account_id])
                            : null)
                        ->color('primary'),
                    TextEntry::make('account_name')
                        ->label('Nom')
                        ->state(fn (Transaction $record) => $record->account?->fullName())
                        ->placeholder('—'),
                    TextEntry::make('main_balance_after_xof')
                        ->label('Solde principal après l\'opération')
                        ->formatStateUsing(fn (?int $state) => $state === null ? null : Xof::format($state))
                        ->placeholder('Non enregistré'),
                ]),
            Section::make('Contrepartie')
                ->columns(3)
                ->schema([
                    TextEntry::make('counterparty_name')->label('Nom')->placeholder('—'),
                    TextEntry::make('counterparty_phone_number')->label('Téléphone')->placeholder('—'),
                    TextEntry::make('counterpart')
                        ->label('Écriture liée')
                        ->state(fn (Transaction $record) => static::findCounterpart($record)?->reference)
                        ->url(fn (Transaction $record) => ($counterpart = static::findCounterpart($record))
                            ? static::getUrl('view', ['record' => $counterpart])
                            : null)
                        ->color('primary')
                        ->placeholder('Aucune'),
                    TextEntry::make('note')->label('Note du client')->placeholder('—')->columnSpanFull(),
                ])
                ->visible(fn (Transaction $record) => filled($record->counterparty_name)
                    || filled($record->counterparty_phone_number)
                    || filled($record->note)
                    || static::findCounterpart($record) !== null),
            Section::make('PI-SPI')
                ->columns(2)
                ->schema([
                    TextEntry::make('pispi_end_to_end_id')
                        ->label('Identifiant de bout en bout (end2endId)')
                        ->copyable()
                        ->placeholder('Aucun : l\'opération n\'est pas partie chez un participant'),
                    TextEntry::make('pispi_tx_id')
                        ->label('Identifiant du QR Code (txId)')
                        ->copyable()
                        ->placeholder('—'),
                    TextEntry::make('counterparty_participant_name')->label('Établissement')->placeholder('—'),
                    TextEntry::make('counterparty_country_code')->label('Pays')->placeholder('—'),
                ])
                ->visible(fn (Transaction $record) => $record->type->isPispi()),
            Section::make('Sous-compte concerné')
                ->columns(3)
                ->schema([
                    TextEntry::make('pocket_name')->label('Poche')->placeholder('—'),
                    TextEntry::make('pocket_balance_after_xof')
                        ->label('Solde de la poche après')
                        ->formatStateUsing(fn (?int $state) => $state === null ? null : Xof::format($state))
                        ->placeholder('—'),
                    TextEntry::make('card_last4')
                        ->label('Carte')
                        ->formatStateUsing(fn (?string $state) => $state ? "•••• {$state}" : null)
                        ->placeholder('—'),
                    TextEntry::make('card_balance_after_xof')
                        ->label('Solde de la carte après')
                        ->formatStateUsing(fn (?int $state) => $state === null ? null : Xof::format($state))
                        ->placeholder('—'),
                    TextEntry::make('foreign_currency_code')->label('Devise')->placeholder('—'),
                    TextEntry::make('foreign_balance_after_minor_units')
                        ->label('Solde devise après (unité mineure)')
                        ->numeric(thousandsSeparator: "\u{202F}")
                        ->placeholder('—'),
                ])
                ->visible(fn (Transaction $record) => filled($record->pocket_name)
                    || filled($record->card_last4)
                    || filled($record->foreign_currency_code)),
            Section::make('Technique')
                ->collapsed()
                ->schema([
                    TextEntry::make('id')->label('Identifiant')->copyable(),
                    TextEntry::make('idempotency_key')->label('Clé d\'idempotence')->copyable()->placeholder('—'),
                ]),
        ]);
    }

    // Partagées entre la liste et la fiche (`ViewTransaction`) : même
    // contrôle de rôle, même logique, seule la classe d'action change.
    /** @param class-string<Tables\Actions\Action|Actions\Action> $class */
    public static function resolveAction(string $class): Tables\Actions\Action|Actions\Action
    {
        return $class::make('resolve')
            ->label('Résoudre')
            ->icon('heroicon-o-wrench')
            ->color('warning')
            ->visible(fn (Transaction $record) => auth()->user()->isSuperAdmin()
                && $record->status === TransactionStatus::Pending)
            ->modalHeading('Résoudre une opération en attente')
            ->modalDescription(fn (Transaction $record) => static::summary($record))
            ->form([
                Forms\Components\Radio::make('outcome')
                    ->label('Issue')
                    ->options([
                        'completed' => 'Confirmer : le montant s\'applique au solde du client',
                        'failed' => 'Marquer en échec : aucun effet sur le solde',
                    ])
                    ->required(),
                Forms\Components\Textarea::make('reason')
                    ->label('Motif (obligatoire)')
                    ->required(),
            ])
            ->modalSubmitActionLabel('Résoudre')
            ->action(function (Transaction $record, array $data) {
                // Trois états, comme côté mobile (CLAUDE.md règle
                // 3) : `pending` ne touche jamais le solde tant
                // qu'elle n'est pas confirmée — donc seul le
                // passage à `completed` applique le montant ici.
                $applied = $record->transitionFrom(TransactionStatus::Pending, function (Transaction $record) use ($data) {
                    if ($data['outcome'] === 'completed') {
                        $record->account->increment('balance_xof', $record->amount_xof);
                        $record->status = TransactionStatus::Completed;
                    } else {
                        $record->status = TransactionStatus::Failed;
                        $record->failure_reason = $data['reason'];
                    }
                    $record->auditDescription = 'Opération résolue ('
                        .($data['outcome'] === 'completed' ? 'confirmée' : 'en échec')
                        .') : '.$data['reason'];
                    $record->save();
                });

                if (! $applied) {
                    static::notifyAlreadyHandled();

                    return;
                }

                Notification::make()
                    ->title($data['outcome'] === 'completed' ? 'Opération confirmée' : 'Opération marquée en échec')
                    ->success()
                    ->send();
            });
    }

    /** @param class-string<Tables\Actions\Action|Actions\Action> $class */
    public static function reverseAction(string $class): Tables\Actions\Action|Actions\Action
    {
        return $class::make('reverse')
            ->label('Inverser')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('danger')
            // Un transfert PI-SPI confirmé est irrévocable : les fonds sont chez
            // l'autre participant. L'inverser ici recréditerait un argent déjà
            // parti ; seul un retour de fonds le corrige.
            ->visible(fn (Transaction $record) => auth()->user()->isSuperAdmin()
                && $record->status === TransactionStatus::Completed
                && ! $record->type->isPispi())
            ->form([
                Forms\Components\Textarea::make('reason')
                    ->label('Motif (obligatoire)')
                    ->required(),
            ])
            ->requiresConfirmation()
            ->modalHeading('Inverser cette opération')
            ->modalDescription(fn (Transaction $record) => static::summary($record).' Le montant est reversé au solde du client. Si ce mouvement a un pendant chez un autre compte (transfert P2P, envoi IPchange), son solde est débité en retour dans la même opération, annulée si ce compte n\'a plus assez pour ça.')
            ->modalSubmitActionLabel('Inverser')
            ->action(function (Transaction $record, array $data) {
                try {
                    $applied = DB::transaction(function () use ($record, $data) {
                        if (! static::reverseOne($record, $data['reason'])) {
                            return false;
                        }

                        // Un transfert P2P/IPchange crée deux écritures liées
                        // par convention de référence (`REF` chez l'émetteur,
                        // `REF-R` chez le destinataire — voir TransferController
                        // et ForeignBalanceController::send). Inverser une seule
                        // des deux laisserait l'argent dupliqué : le destinataire
                        // garderait la somme reçue tout en la recréditant à
                        // l'émetteur. On inverse donc aussi le pendant s'il existe
                        // et n'a pas déjà été traité.
                        $counterpart = static::findCounterpart($record);
                        if ($counterpart) {
                            static::reverseOne($counterpart, $data['reason']);
                        }

                        return true;
                    });
                } catch (InsufficientFundsException) {
                    Notification::make()
                        ->title('Inversion impossible')
                        ->body('Le compte en face de ce mouvement n\'a plus un solde suffisant pour être débité en retour. Rien n\'a été modifié.')
                        ->danger()
                        ->send();

                    return;
                }

                if (! $applied) {
                    static::notifyAlreadyHandled();

                    return;
                }

                Notification::make()->title('Opération inversée')->success()->send();
            });
    }

    private static function notifyAlreadyHandled(): void
    {
        Notification::make()
            ->title('Opération déjà traitée')
            ->body('Son état a changé entre-temps. Rien n\'a été modifié.')
            ->warning()
            ->send();
    }

    // Rappel en tête de chaque confirmation : on agit sur cette opération-ci,
    // pour ce client-ci.
    private static function summary(Transaction $record): string
    {
        $client = $record->account?->fullName() ?? $record->account?->displayPhoneNumber() ?? 'client inconnu';

        return sprintf(
            '%s de %s pour %s (réf. %s).',
            $record->type->getLabel(),
            Xof::format($record->amount_xof, signed: true),
            $client,
            $record->reference ?? '—',
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'view' => Pages\ViewTransaction::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    // Annule l'effet d'une écriture sur le solde de son compte (verrou
    // pessimiste, comme `LocksRowsForUpdate` côté API — voir CLAUDE.md).
    // Générique dans les deux sens : annuler un débit (amount_xof < 0)
    // recrédite, annuler un crédit (amount_xof > 0) redébite.
    // `false` si elle n'était plus `completed` : rien n'est modifié.
    private static function reverseOne(Transaction $record, string $reason): bool
    {
        return $record->transitionFrom(TransactionStatus::Completed, function (Transaction $record) use ($reason) {
            /** @var Account $account */
            $account = $record->account()->lockForUpdate()->firstOrFail();
            $undoAmount = -$record->amount_xof;

            if ($undoAmount < 0 && $account->balance_xof < abs($undoAmount)) {
                throw new InsufficientFundsException;
            }

            $account->increment('balance_xof', $undoAmount);
            $record->status = TransactionStatus::Reversed;
            $record->failure_reason = $reason;
            $record->auditDescription = 'Opération inversée : '.$reason;
            $record->save();
        });
    }

    public static function findCounterpart(Transaction $record): ?Transaction
    {
        if ($record->reference === null) {
            return null;
        }

        $counterpartReference = str_ends_with($record->reference, '-R')
            ? substr($record->reference, 0, -2)
            : "{$record->reference}-R";

        return Transaction::where('reference', $counterpartReference)
            ->where('id', '!=', $record->id)
            ->first();
    }
}
