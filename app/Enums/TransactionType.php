<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Miroir exact de `TransactionType` dans api/openapi.yaml.
enum TransactionType: string implements HasLabel
{
    case TransferIn = 'transferIn';
    case TransferOut = 'transferOut';
    case CashIn = 'cashIn';
    case CashOut = 'cashOut';
    case CardPayment = 'cardPayment';
    case MerchantPayment = 'merchantPayment';
    case BillPayment = 'billPayment';
    case CreditPurchase = 'creditPurchase';
    case PocketTransferIn = 'pocketTransferIn';
    case PocketTransferOut = 'pocketTransferOut';
    case CardTopUp = 'cardTopUp';
    case CardWithdrawal = 'cardWithdrawal';
    case ForeignExchangeIn = 'foreignExchangeIn';
    case ForeignExchangeOut = 'foreignExchangeOut';
    case ForeignTransferOut = 'foreignTransferOut';
    case InsurancePurchase = 'insurancePurchase';
    case InsuranceRefund = 'insuranceRefund';
    case EsimActivation = 'esimActivation';
    case PispiTransferOut = 'pispiTransferOut';
    case PispiTransferIn = 'pispiTransferIn';
    case PispiReturnOut = 'pispiReturnOut';
    case PispiReturnIn = 'pispiReturnIn';
    case TransportTicket = 'transportTicket';

    /** @return array<int, self> */
    public static function pispi(): array
    {
        return [self::PispiTransferOut, self::PispiTransferIn, self::PispiReturnOut, self::PispiReturnIn];
    }

    public function isPispi(): bool
    {
        return in_array($this, self::pispi(), true);
    }

    // Libellé français affiché dans le back-office (badges, filtres,
    // listes) — jamais la valeur technique brute.
    public function getLabel(): string
    {
        return match ($this) {
            self::TransferIn => 'Transfert reçu',
            self::TransferOut => 'Transfert envoyé',
            self::CashIn => 'Dépôt',
            self::CashOut => 'Retrait',
            self::CardPayment => 'Paiement par carte',
            self::MerchantPayment => 'Paiement marchand',
            self::BillPayment => 'Paiement de facture',
            self::CreditPurchase => 'Achat de crédit',
            self::PocketTransferIn => 'Versement en poche',
            self::PocketTransferOut => 'Retrait de poche',
            self::CardTopUp => 'Recharge de carte',
            self::CardWithdrawal => 'Retrait de carte',
            self::ForeignExchangeIn => 'Devise convertie ou reçue',
            self::ForeignExchangeOut => 'Conversion vers devise',
            self::ForeignTransferOut => 'Envoi en devise',
            self::InsurancePurchase => 'Achat d\'assurance',
            self::InsuranceRefund => 'Remboursement d\'assurance',
            self::EsimActivation => 'Activation eSIM',
            self::PispiTransferOut => 'Transfert PI-SPI envoyé',
            self::PispiTransferIn => 'Transfert PI-SPI reçu',
            self::PispiReturnOut => 'Fonds rendus par PI-SPI',
            self::PispiReturnIn => 'Fonds retournés par PI-SPI',
            self::TransportTicket => 'Billet de transport',
        };
    }
}
