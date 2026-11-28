<?php

namespace App\Filament\Resources\KycDocumentResource\Pages;

use App\Filament\Resources\KycDocumentResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

// Écran de revue : la pièce en grand et la décision au même endroit.
class ViewKycDocument extends ViewRecord
{
    protected static string $resource = KycDocumentResource::class;

    public function getTitle(): string
    {
        $account = $this->getRecord()->account;

        return 'Dossier KYC · '.($account->fullName() ?? $account->displayPhoneNumber());
    }

    protected function getHeaderActions(): array
    {
        return [
            KycDocumentResource::approveAction(Action::class),
            KycDocumentResource::rejectAction(Action::class),
        ];
    }
}
