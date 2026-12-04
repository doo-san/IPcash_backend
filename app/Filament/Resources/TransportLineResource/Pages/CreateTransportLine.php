<?php

namespace App\Filament\Resources\TransportLineResource\Pages;

use App\Filament\Resources\TransportLineResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTransportLine extends CreateRecord
{
    protected static string $resource = TransportLineResource::class;

    // Les gares et les tarifs se saisissent sur la fiche de la ligne.
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
