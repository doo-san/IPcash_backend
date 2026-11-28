<?php

namespace App\Filament\Resources\InsurancePolicyResource\Pages;

use App\Filament\Resources\InsurancePolicyResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewInsurancePolicy extends ViewRecord
{
    protected static string $resource = InsurancePolicyResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return 'Contrat '.($record->policy_number ?? $record->plate_number);
    }

    protected function getHeaderActions(): array
    {
        return [
            InsurancePolicyResource::approveAction(Action::class),
            InsurancePolicyResource::rejectAction(Action::class),
        ];
    }
}
