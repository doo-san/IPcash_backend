<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Miroir de `MerchantIdentifierType` dans merchant.dart côté Flutter.
enum MerchantIdentifierType: string implements HasLabel
{
    case PhoneNumber = 'phoneNumber';
    case MerchantId = 'merchantId';
    case QrCode = 'qrCode';

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::PhoneNumber => 'Numéro de téléphone',
            self::MerchantId => 'Identifiant marchand',
            self::QrCode => 'QR code',
        };
    }
}
