<?php

namespace App\Filament\Resources;

use App\Enums\KycVerificationStatus;
use App\Filament\Resources\KycDocumentResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Models\Account;
use App\Models\KycDocument;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

// File de revue KYC — le cœur du travail manuel de l'admin (voir la
// décision produit : revue 100% manuelle au démarrage, aucun prestataire
// OCR/face-match branché). Aucune édition libre du statut : seules les
// actions Approuver/Rejeter changent l'état, et elles répercutent toujours
// le résultat sur `accounts.kyc_status` (source lue par l'app mobile). Le
// nom déclaré à l'inscription (`account.full_name`) est volontairement mis
// en avant à côté du document : c'est la comparaison manuelle de base de
// toute vérification d'identité. Pas de section « analyse automatique » —
// `document_analysis`/`face_verification` sur le modèle ne sont jamais
// renseignés par le vrai parcours (le contrat `/kyc/documents` ne les
// transmet pas, ils ne servent qu'à l'écran du client) : les afficher
// aurait laissé croire à une analyse qui n'a jamais lieu côté admin.
class KycDocumentResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = KycDocument::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Revue KYC';

    protected static ?string $navigationGroup = 'Clients';

    protected static ?string $modelLabel = 'dossier KYC';

    protected static ?string $pluralModelLabel = 'dossiers KYC';

    protected static ?int $navigationSort = 20;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereIn('status', ['pending', 'review'])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['account.phone_number', 'account.first_name', 'account.last_name'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return 'Dossier KYC · '.($record->account->fullName() ?? $record->account->displayPhoneNumber());
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Statut' => $record->status->getLabel()];
    }

    public const REJECTION_PRESETS = [
        'Photo floue ou illisible : merci de reprendre la photo en pleine lumière.',
        'Pièce expirée : merci d\'envoyer une pièce en cours de validité.',
        'Le nom sur la pièce ne correspond pas au nom déclaré.',
        'Le selfie ne correspond pas à la photo de la pièce.',
        'Recto ou verso manquant.',
    ];

    public static function table(Table $table): Table
    {
        return $table
            // File d'attente : le plus ancien dossier d'abord, et seulement
            // ceux qui attendent une décision (filtre modifiable).
            ->defaultSort('submitted_at', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('account.phone_number')
                    ->label('Client')
                    ->searchable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Nom déclaré')
                    ->state(fn (KycDocument $record) => $record->account->fullName() ?? '—')
                    ->searchable(query: fn ($query, string $search) => $query->whereHas(
                        'account',
                        fn ($accountQuery) => $accountQuery
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%"),
                    )),
                Tables\Columns\TextColumn::make('document_type')
                    ->label('Type de document'),
                Tables\Columns\TextColumn::make('has_client_side_anomaly')
                    ->label('Anomalie')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Signalée par l\'app' : 'Aucune')
                    ->color(fn (bool $state) => $state ? 'warning' : 'gray')
                    ->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Soumis le')
                    ->dateTime('d/m/Y H:i')
                    ->since()
                    ->sortable(),
                Tables\Columns\TextColumn::make('reviewer.name')
                    ->label('Revu par')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->multiple()
                    ->options([
                        'pending' => KycVerificationStatus::Pending->getLabel(),
                        'review' => KycVerificationStatus::Review->getLabel(),
                        'verified' => KycVerificationStatus::Verified->getLabel(),
                        'rejected' => KycVerificationStatus::Rejected->getLabel(),
                    ])
                    ->default(['pending', 'review']),
            ])
            ->emptyStateHeading('Aucun dossier à examiner')
            ->emptyStateDescription('Les nouveaux dossiers envoyés depuis l\'app apparaîtront ici. Retirez le filtre pour voir les dossiers déjà traités.')
            ->emptyStateIcon('heroicon-o-check-badge')
            ->actions([
                Tables\Actions\ViewAction::make()->label('Examiner'),
                static::approveAction(Tables\Actions\Action::class),
                static::rejectAction(Tables\Actions\Action::class),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Identité à vérifier')
                ->description('Comparez le nom déclaré et le visage du selfie à la pièce ci-dessous.')
                ->columns(3)
                ->schema([
                    TextEntry::make('account.full_name')
                        ->label('Nom déclaré à l\'inscription')
                        ->size(TextEntry\TextEntrySize::Large)
                        ->weight('bold')
                        ->state(fn (KycDocument $record) => $record->account->fullName() ?? '—'),
                    TextEntry::make('document_type')->label('Type de pièce'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('account.phone_number')
                        ->label('Téléphone')
                        ->state(fn (KycDocument $record) => $record->account->displayPhoneNumber())
                        ->url(fn (KycDocument $record) => AccountResource::getUrl('view', ['record' => $record->account_id]))
                        ->color('primary'),
                    TextEntry::make('submitted_at')->label('Soumis le')->dateTime('d/m/Y H:i'),
                    TextEntry::make('has_client_side_anomaly')
                        ->label('Contrôle de l\'app')
                        ->formatStateUsing(fn (bool $state) => $state
                            ? 'Anomalie signalée : examinez avec attention'
                            : 'Aucune anomalie signalée')
                        ->color(fn (bool $state) => $state ? 'warning' : 'gray'),
                ]),
            Section::make('Pièces fournies')
                ->description('Cliquez sur une image pour l\'ouvrir en plein format (lien valable 5 minutes).')
                ->schema([
                    ViewEntry::make('evidence')->view('filament.kyc.evidence')->hiddenLabel(),
                ]),
            Section::make('Décision')
                ->columns(3)
                ->visible(fn (KycDocument $record) => $record->reviewed_at !== null)
                ->schema([
                    TextEntry::make('reviewer.name')->label('Revu par')->placeholder('—'),
                    TextEntry::make('reviewed_at')->label('Le')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('rejection_reason')->label('Motif de rejet')->placeholder('—'),
                ]),
            Section::make()
                ->visible(fn (KycDocument $record) => ! auth()->user()->isSuperAdmin() && static::isAwaitingDecision($record))
                ->schema([
                    TextEntry::make('support_notice')
                        ->hiddenLabel()
                        ->state('La décision sur ce dossier est réservée au super administrateur. Signalez-lui le dossier si le client attend.')
                        ->icon('heroicon-o-information-circle')
                        ->color('gray'),
                ]),
        ]);
    }

    // Partagées entre la file (liste) et l'écran de revue (`ViewKycDocument`).
    /** @param class-string<Tables\Actions\Action|Actions\Action> $class */
    public static function approveAction(string $class): Tables\Actions\Action|Actions\Action
    {
        return $class::make('approve')
            ->label('Approuver')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (KycDocument $record) => auth()->user()->isSuperAdmin() && static::isAwaitingDecision($record))
            ->requiresConfirmation()
            ->modalHeading('Approuver ce dossier KYC')
            ->modalDescription(fn (KycDocument $record) => sprintf(
                'Vous confirmez que la pièce (%s) et le selfie correspondent à %s. Le client pourra envoyer et recevoir de l\'argent.',
                $record->document_type->getLabel(),
                $record->account->fullName() ?? $record->account->displayPhoneNumber(),
            ))
            ->modalSubmitActionLabel('Approuver')
            ->action(function (KycDocument $record, $livewire) {
                static::decide($record, KycVerificationStatus::Verified);
                static::goToNext($livewire, $record);
            });
    }

    /** @param class-string<Tables\Actions\Action|Actions\Action> $class */
    public static function rejectAction(string $class): Tables\Actions\Action|Actions\Action
    {
        return $class::make('reject')
            ->label('Rejeter')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->outlined()
            ->visible(fn (KycDocument $record) => auth()->user()->isSuperAdmin() && static::isAwaitingDecision($record))
            ->modalHeading('Rejeter ce dossier KYC')
            ->modalDescription('Le client verra le motif dans l\'app et pourra renvoyer son dossier.')
            ->form([
                Forms\Components\Select::make('preset')
                    ->label('Motif courant')
                    ->options(array_combine(self::REJECTION_PRESETS, self::REJECTION_PRESETS))
                    ->placeholder('Choisir un motif ou écrire le vôtre')
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Forms\Set $set) => $state ? $set('reason', $state) : null)
                    ->dehydrated(false),
                Forms\Components\Textarea::make('reason')
                    ->label('Motif du rejet (visible par le client)')
                    ->required(),
            ])
            ->modalSubmitActionLabel('Rejeter')
            ->action(function (KycDocument $record, array $data, $livewire) {
                static::decide($record, KycVerificationStatus::Rejected, $data['reason']);
                static::goToNext($livewire, $record);
            });
    }

    public static function isAwaitingDecision(KycDocument $record): bool
    {
        return in_array($record->status, [KycVerificationStatus::Pending, KycVerificationStatus::Review], true);
    }

    // Depuis l'écran de revue, enchaîne sur le dossier suivant de la file
    // (le plus ancien en attente) plutôt que de renvoyer à la liste.
    private static function goToNext(mixed $livewire, KycDocument $current): void
    {
        if (! $livewire instanceof ViewRecord) {
            return;
        }

        $next = KycDocument::query()
            ->whereIn('status', ['pending', 'review'])
            ->whereKeyNot($current->getKey())
            ->orderBy('submitted_at')
            ->first();

        $livewire->redirect($next
            ? static::getUrl('view', ['record' => $next])
            : static::getUrl('index'));
    }

    private static function decide(KycDocument $record, KycVerificationStatus $decision, ?string $reason = null): void
    {
        $record->status = $decision;
        $record->rejection_reason = $reason;
        $record->reviewed_by = auth()->id();
        $record->reviewed_at = now();
        $record->auditDescription = $decision === KycVerificationStatus::Verified
            ? 'KYC approuvé'
            : 'KYC rejeté. Motif : '.$reason;
        $record->save();

        /** @var Account $account */
        $account = $record->account;
        $account->kyc_status = $decision;
        $account->kyc_rejection_reason = $reason;
        $account->auditDescription = $decision === KycVerificationStatus::Verified
            ? 'Identité vérifiée (KYC approuvé)'
            : 'KYC rejeté. Motif : '.$reason;
        $account->save();

        Notification::make()
            ->title($decision === KycVerificationStatus::Verified ? 'KYC approuvé' : 'KYC rejeté')
            ->success()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKycDocuments::route('/'),
            'view' => Pages\ViewKycDocument::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
