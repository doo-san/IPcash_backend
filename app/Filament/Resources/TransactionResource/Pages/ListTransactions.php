<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Resources\TransactionResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes'),
            'pispi' => Tab::make('PI-SPI')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('type', TransactionType::pispi())),
            // PI-SPI répond en 20 secondes au plus : au-delà d'une minute, la
            // réponse s'est perdue et l'opération est à vérifier auprès du
            // participant. Ce n'est pas un échec pour autant.
            'pispi_overdue' => Tab::make('PI-SPI à vérifier')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereIn('type', TransactionType::pispi())
                    ->where('status', TransactionStatus::Pending)
                    ->where('created_at', '<', now()->subMinute())),
        ];
    }
}
