<?php

namespace App\Filament\Resources\TransportLineResource\Pages;

use App\Filament\Resources\TransportLineResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTransportLine extends EditRecord
{
    protected static string $resource = TransportLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
