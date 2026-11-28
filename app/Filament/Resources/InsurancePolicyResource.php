<?php

namespace App\Filament\Resources;

use App\Enums\InsurancePolicyStatus;
use App\Filament\Pages\AppConfigPage;
use App\Filament\Resources\InsurancePolicyResource\Pages;
use App\Filament\Support\FrenchResourceLabels;
use App\Filament\Support\Xof;
use App\Models\InsurancePolicy;
use App\Services\Insurance\InsurancePolicyDecisionException;
use App\Services\Insurance\InsurancePolicyService;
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
use Illuminate\Support\Facades\Storage;

// File des contrats d'assurance souscrits depuis l'app (payés, en attente).
// Valider émet l'attestation PDF (voir InsurancePolicyService) ; Rejeter
// rembourse intégralement le client. Les deux actions sont réservées à
// `super_admin`, comme toute décision qui engage de l'argent.
class InsurancePolicyResource extends Resource
{
    use FrenchResourceLabels;

    protected static ?string $model = InsurancePolicy::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = "Contrats d'assurance";

    protected static ?string $modelLabel = "contrat d'assurance";

    protected static ?string $navigationGroup = 'Clients';

    protected static ?string $pluralModelLabel = "contrats d'assurance";

    protected static ?int $navigationSort = 30;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', InsurancePolicyStatus::Pending)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['plate_number', 'policy_number', 'account.phone_number'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return 'Contrat '.($record->policy_number ?? $record->plate_number);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Client' => $record->account->displayPhoneNumber(), 'Statut' => $record->status->getLabel()];
    }

    public static function table(Table $table): Table
    {
        return $table
            // File d'attente : les contrats en attente d'abord, le plus ancien en tête.
            ->defaultSort(fn ($query) => $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderBy('created_at'))
            ->columns([
                Tables\Columns\TextColumn::make('account.phone_number')->label('Client')->searchable(),
                Tables\Columns\TextColumn::make('insurance_type')->label('Type')->badge(),
                Tables\Columns\TextColumn::make('plate_number')->label('Immatriculation')->searchable(),
                Tables\Columns\TextColumn::make('duration_months')->label('Durée')->suffix(' mois'),
                Tables\Columns\TextColumn::make('price_xof')
                    ->label('Prix')
                    ->formatStateUsing(fn (int $state) => Xof::format($state)),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                Tables\Columns\TextColumn::make('policy_number')->label('N° de police')->placeholder('—')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Souscrit le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options(InsurancePolicyStatus::class),
            ])
            ->emptyStateHeading('Aucun contrat')
            ->emptyStateDescription('Les contrats souscrits depuis l\'app apparaîtront ici, en attente de validation.')
            ->emptyStateIcon('heroicon-o-shield-check')
            ->actions([
                Tables\Actions\ViewAction::make()->label('Examiner'),
                static::approveAction(Tables\Actions\Action::class),
                static::rejectAction(Tables\Actions\Action::class),
                Tables\Actions\Action::make('downloadAttestation')
                    ->label('Attestation')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (InsurancePolicy $record) => $record->attestation_path !== null)
                    ->action(fn (InsurancePolicy $record) => Storage::disk('insurance')->download(
                        $record->attestation_path,
                        "attestation-{$record->policy_number}.pdf",
                    )),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Avant de valider')
                ->icon('heroicon-o-exclamation-triangle')
                ->iconColor('warning')
                ->visible(fn (InsurancePolicy $record) => $record->status === InsurancePolicyStatus::Pending
                    && InsurancePolicyService::missingSettings() !== [])
                ->schema([
                    TextEntry::make('missing_settings')
                        ->hiddenLabel()
                        ->state(fn () => 'L\'attestation ne peut pas être émise : renseignez d\'abord '
                            .implode(', ', InsurancePolicyService::missingSettings())
                            .' dans « Réglages de l\'application ».')
                        ->url(AppConfigPage::getUrl())
                        ->color('warning'),
                ]),
            Section::make('Client')
                ->columns(3)
                ->schema([
                    TextEntry::make('account.phone_number')
                        ->label('Téléphone')
                        ->url(fn (InsurancePolicy $record) => AccountResource::getUrl('view', ['record' => $record->account_id]))
                        ->color('primary'),
                    TextEntry::make('insured')
                        ->label('Nom')
                        ->state(fn (InsurancePolicy $record) => $record->account->fullName() ?? '—'),
                    TextEntry::make('account.kyc_status')->label('KYC')->badge(),
                ]),
            Section::make('Contrat')
                ->columns(3)
                ->schema([
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('insurance_type')->label('Type'),
                    TextEntry::make('duration_months')->label('Durée')->suffix(' mois'),
                    TextEntry::make('price_xof')->label('Prix')->formatStateUsing(fn (int $state) => Xof::format($state)),
                    TextEntry::make('fee_xof')->label('Frais')->formatStateUsing(fn (int $state) => Xof::format($state)),
                    TextEntry::make('policy_number')->label('N° de police')->placeholder('—'),
                    TextEntry::make('starts_at')->label('Début')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('ends_at')->label('Fin')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('rejection_reason')->label('Motif de rejet')->placeholder('—'),
                ]),
            Section::make('Véhicule (déclaratif)')
                ->columns(3)
                ->schema([
                    TextEntry::make('plate_number')->label('Immatriculation'),
                    TextEntry::make('vehicle_brand')->label('Marque')->placeholder('—'),
                    TextEntry::make('vehicle_usage')->label('Usage'),
                    TextEntry::make('horsepower')->label('Puissance (CV)')->placeholder('—'),
                    TextEntry::make('seats')->label('Places')->placeholder('—'),
                    TextEntry::make('age_bracket')->label('Âge')->placeholder('—'),
                    TextEntry::make('displacement_cc')->label('Cylindrée (cm³)')->placeholder('—'),
                    TextEntry::make('body_type')->label('Carrosserie')->placeholder('—'),
                ]),
            Section::make('Revue')
                ->columns(2)
                ->schema([
                    TextEntry::make('reviewer.name')->label('Traité par')->placeholder('—'),
                    TextEntry::make('reviewed_at')->label('Le')->dateTime('d/m/Y H:i')->placeholder('—'),
                ]),
        ]);
    }

    // Partagées entre la file (liste) et la fiche du contrat.
    /** @param class-string<Tables\Actions\Action|Actions\Action> $class */
    public static function approveAction(string $class): Tables\Actions\Action|Actions\Action
    {
        return $class::make('approve')
            ->label('Valider')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (InsurancePolicy $record) => auth()->user()->isSuperAdmin()
                && $record->status === InsurancePolicyStatus::Pending)
            ->requiresConfirmation()
            ->modalHeading('Valider ce contrat')
            // Les mentions manquantes sont annoncées dans la fenêtre, avant
            // toute confirmation, et le bouton reste inactif tant qu'elles
            // ne sont pas renseignées.
            ->modalDescription(fn (InsurancePolicy $record) => ($missing = InsurancePolicyService::missingSettings()) !== []
                ? 'Impossible pour l\'instant : renseignez '.implode(', ', $missing).' dans « Réglages de l\'application ».'
                : sprintf(
                    'Contrat %s pour %s (%s, %d mois, %s). Il devient actif aujourd\'hui et l\'attestation PDF est émise.',
                    $record->insurance_type->getLabel(),
                    $record->account->fullName() ?? $record->account->displayPhoneNumber(),
                    $record->plate_number,
                    $record->duration_months,
                    Xof::format($record->price_xof),
                ))
            ->modalSubmitAction(fn ($action) => $action->disabled(InsurancePolicyService::missingSettings() !== []))
            ->modalSubmitActionLabel('Valider et émettre l\'attestation')
            ->action(function (InsurancePolicy $record) {
                $missing = InsurancePolicyService::missingSettings();
                if ($missing !== []) {
                    Notification::make()
                        ->title('Mentions de l\'attestation incomplètes')
                        ->body('À renseigner dans Réglages de l\'application : '.implode(', ', $missing).'.')
                        ->danger()
                        ->send();

                    return;
                }

                static::decide(fn (InsurancePolicyService $service) => $service->approve($record, auth()->user()), 'Contrat validé, attestation émise');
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
            ->visible(fn (InsurancePolicy $record) => auth()->user()->isSuperAdmin()
                && $record->status === InsurancePolicyStatus::Pending)
            ->form([
                Forms\Components\Textarea::make('reason')
                    ->label('Motif du rejet (visible par le client)')
                    ->required()
                    ->maxLength(255),
            ])
            ->modalHeading('Rejeter ce contrat')
            ->modalDescription(fn (InsurancePolicy $record) => sprintf(
                '%s est intégralement remboursé (%s, prix et frais) sur son solde.',
                $record->account->fullName() ?? $record->account->displayPhoneNumber(),
                Xof::format($record->price_xof + $record->fee_xof),
            ))
            ->modalSubmitActionLabel('Rejeter et rembourser')
            ->action(fn (InsurancePolicy $record, array $data) => static::decide(
                fn (InsurancePolicyService $service) => $service->reject($record, auth()->user(), $data['reason']),
                'Contrat rejeté, client remboursé',
            ));
    }

    /** @param  callable(InsurancePolicyService): InsurancePolicy  $decision */
    private static function decide(callable $decision, string $successTitle): void
    {
        try {
            $decision(app(InsurancePolicyService::class));
        } catch (InsurancePolicyDecisionException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title($successTitle)->success()->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsurancePolicies::route('/'),
            'view' => Pages\ViewInsurancePolicy::route('/{record}'),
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
