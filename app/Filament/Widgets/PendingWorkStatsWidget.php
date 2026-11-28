<?php

namespace App\Filament\Widgets;

use App\Enums\InsurancePolicyStatus;
use App\Filament\Resources\AccountResource;
use App\Filament\Resources\ContactMessageResource;
use App\Filament\Resources\InsurancePolicyResource;
use App\Filament\Resources\KycDocumentResource;
use App\Filament\Resources\TransactionResource;
use App\Models\Account;
use App\Models\ContactMessage;
use App\Models\InsurancePolicy;
use App\Models\KycDocument;
use App\Models\Transaction;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

// « À traiter » : tout ce qui attend une décision du staff, en tête du
// tableau de bord. Chaque carte ouvre la liste déjà filtrée sur ce qui
// reste à faire, et indique depuis quand le plus ancien attend.
class PendingWorkStatsWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected ?string $heading = 'À traiter';

    // Filament ne propose que 1 à 4 colonnes : 3 donne deux rangées
    // lisibles (identité et contrats, puis argent et messages).
    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $kyc = KycDocument::whereIn('status', ['pending', 'review']);
        $policies = InsurancePolicy::where('status', InsurancePolicyStatus::Pending);
        $upgrades = Account::whereNotNull('limit_upgrade_requested_tier');
        $transactions = Transaction::where('status', 'pending');
        $messages = ContactMessage::whereNull('read_at');

        return [
            $this->queue(
                'Dossiers KYC',
                (clone $kyc)->count(),
                (clone $kyc)->min('submitted_at'),
                'heroicon-o-identification',
                KycDocumentResource::getUrl('index', ['tableFilters' => ['status' => ['values' => ['pending', 'review']]]]),
            ),
            $this->queue(
                'Contrats d\'assurance',
                (clone $policies)->count(),
                (clone $policies)->min('created_at'),
                'heroicon-o-shield-check',
                InsurancePolicyResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'pending']]]),
            ),
            $this->queue(
                'Déplafonnements',
                (clone $upgrades)->count(),
                (clone $upgrades)->min('limit_upgrade_requested_at'),
                'heroicon-o-arrow-trending-up',
                AccountResource::getUrl('index', ['tableFilters' => ['limit_upgrade_requested' => ['isActive' => true]]]),
            ),
            $this->queue(
                'Opérations en attente',
                (clone $transactions)->count(),
                (clone $transactions)->min('created_at'),
                'heroicon-o-clock',
                TransactionResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'pending']]]),
            ),
            $this->queue(
                'Messages non lus',
                (clone $messages)->count(),
                (clone $messages)->min('created_at'),
                'heroicon-o-envelope',
                ContactMessageResource::getUrl('index'),
            ),
        ];
    }

    private function queue(string $label, int $count, CarbonInterface|string|null $oldest, string $icon, string $url): Stat
    {
        $description = $count === 0
            ? 'Rien en attente'
            : 'Le plus ancien attend '.str_replace('il y a ', 'depuis ', Carbon::parse($oldest)->diffForHumans());

        return Stat::make($label, $count)
            ->description($description)
            ->icon($icon)
            ->color($count > 0 ? 'warning' : 'gray')
            ->url($url);
    }
}
