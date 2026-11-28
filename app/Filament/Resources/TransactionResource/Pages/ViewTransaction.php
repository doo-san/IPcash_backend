<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewTransaction extends ViewRecord
{
    protected static string $resource = TransactionResource::class;

    public function getTitle(): string
    {
        return 'Transaction '.($this->getRecord()->reference ?? '');
    }

    // Les décisions se prennent ici, avec le détail de l'opération sous les
    // yeux, et pas seulement depuis une ligne de la liste.
    protected function getHeaderActions(): array
    {
        return [
            TransactionResource::resolveAction(Action::class),
            TransactionResource::reverseAction(Action::class),
        ];
    }
}
