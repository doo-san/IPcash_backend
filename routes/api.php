<?php

use App\Http\Controllers\Api\AccountClosureController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeneficiaryController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\CashioController;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\CreditController;
use App\Http\Controllers\Api\EsimController;
use App\Http\Controllers\Api\ForeignBalanceController;
use App\Http\Controllers\Api\InsuranceController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\OrangeMoneyWebhookController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PispiController;
use App\Http\Controllers\Api\PocketController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\SupportController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\TransportController;
use App\Http\Controllers\Api\WaveWebhookController;
use Illuminate\Support\Facades\Route;

// Chemins alignés sur api/openapi.yaml (source de vérité, voir CLAUDE.md
// côté Flutter). Un groupe par tag du contrat.
// Réglages publics de l'app (maintenance, version minimale, limites, services),
// lus avant la connexion — voir ConfigController.
Route::get('config', [ConfigController::class, 'show']);
// Pays proposés à la saisie du numéro de téléphone, donc avant la connexion.
Route::get('providers/countries', [ProviderController::class, 'countries']);

Route::prefix('auth')->group(function () {
    Route::post('register/phone', [AuthController::class, 'registerPhone'])
        ->middleware('throttle:6,1');
    Route::post('otp/verify', [AuthController::class, 'verifyOtp']);
    Route::post('pin', [AuthController::class, 'createPin'])
        ->middleware(['throttle:10,1', 'session.token']);
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');
    // Même limite que `login` : l'échange de refresh token fait, comme lui,
    // un scan bcrypt linéaire sur toutes les lignes valides (voir
    // `AuthController::refresh()`) — sans throttle, un essai en masse de
    // jetons devinés serait aussi un vecteur de déni de service.
    Route::post('refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'account.notBlocked', 'maintenance'])->group(function () {
        Route::post('register/personal-info', [AuthController::class, 'personalInfo']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('kyc')->middleware(['auth:sanctum', 'account.notBlocked', 'maintenance'])->group(function () {
    Route::post('document/analyze', [KycController::class, 'analyzeDocument']);
    Route::post('face/verify', [KycController::class, 'verifyFace']);
    Route::post('documents', [KycController::class, 'submitDocuments']);
    Route::get('status', [KycController::class, 'status']);
});

Route::middleware(['auth:sanctum', 'account.notBlocked', 'maintenance'])->group(function () {
    Route::prefix('accounts/me')->group(function () {
        Route::get('/', [AccountController::class, 'me']);
        Route::get('balance', [AccountController::class, 'balance']);
        Route::get('limits', [AccountController::class, 'limits']);
        Route::post('limits/upgrade-request', [AccountController::class, 'requestLimitUpgrade']);
    });

    Route::prefix('transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index']);
        Route::get('{id}', [TransactionController::class, 'show']);
    });

    Route::get('providers/mobile-money', [ProviderController::class, 'mobileMoney']);
    Route::get('providers/financial-institutions', [ProviderController::class, 'financialInstitutions']);

    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::patch('/', [ProfileController::class, 'update']);
        Route::get('sessions', [ProfileController::class, 'sessions']);
        Route::delete('sessions/{id}', [ProfileController::class, 'revokeSession']);
        Route::get('closure', [AccountClosureController::class, 'eligibility']);
        Route::post('close', [AccountClosureController::class, 'close'])->middleware('throttle:account-closure');
    });

    Route::prefix('transfers')->middleware('feature:transfer')->group(function () {
        Route::post('quote', [TransferController::class, 'quote']);
        Route::post('p2p', [TransferController::class, 'sendP2p'])->middleware(['kyc.verified', 'idempotency']);
    });

    // Devis sans effet : ni clé d'idempotence ni mouvement d'argent.
    Route::post('cashio/quote', [CashioController::class, 'quote'])->middleware(['kyc.verified', 'feature:cashio']);

    Route::middleware(['kyc.verified', 'idempotency'])->group(function () {
        Route::middleware('feature:cashio')->group(function () {
            Route::post('cashin', [CashioController::class, 'cashin']);
            Route::post('cashin/card', [CashioController::class, 'cashinCard']);
            Route::post('cashin/bank', [CashioController::class, 'cashinBank']);
            Route::post('cashin/paypal', [CashioController::class, 'cashinPaypal']);
            Route::post('cashout', [CashioController::class, 'cashout']);
        });

        Route::prefix('foreign-balances')->middleware('feature:cashchange')->group(function () {
            Route::post('convert-from-xof', [ForeignBalanceController::class, 'convertFromXof']);
            Route::post('convert-to-xof', [ForeignBalanceController::class, 'convertToXof']);
            Route::post('pay-merchant', [ForeignBalanceController::class, 'payMerchant']);
            Route::post('send', [ForeignBalanceController::class, 'send']);
        });
    });
    Route::middleware('feature:cashchange')->group(function () {
        Route::get('foreign-balances', [ForeignBalanceController::class, 'index']);
    });
    // Hors `feature:cashchange` : l'app s'en sert aussi pour afficher les
    // montants dans la devise choisie par le client, même sans sous-compte.
    Route::get('exchange-rates', [ForeignBalanceController::class, 'exchangeRates']);

    Route::prefix('cards')->middleware('feature:card')->group(function () {
        Route::get('/', [CardController::class, 'index']);
        Route::get('ephemeral-card', [CardController::class, 'getEphemeralCard']);
        Route::delete('ephemeral-card', [CardController::class, 'destroyEphemeralCard']);
        Route::post('ephemeral-card/recharge', [CardController::class, 'rechargeEphemeralCard'])
            ->middleware(['kyc.verified', 'idempotency']);
        Route::post('ephemeral-card/transfer-out', [CardController::class, 'transferOutEphemeralCard'])
            ->middleware(['kyc.verified', 'idempotency']);
        Route::delete('{id}', [CardController::class, 'destroy'])->middleware(['kyc.verified', 'idempotency']);
        Route::post('{id}/freeze', [CardController::class, 'freeze']);
        Route::post('{id}/unfreeze', [CardController::class, 'unfreeze']);
        Route::post('{id}/reveal', [CardController::class, 'reveal']);
        Route::post('{id}/ephemeral-card', [CardController::class, 'generateEphemeralCard'])
            ->middleware(['kyc.verified', 'idempotency']);
        Route::post('{id}/recharge', [CardController::class, 'recharge'])->middleware(['kyc.verified', 'idempotency']);
        Route::post('{id}/transfer-out', [CardController::class, 'transferOut'])->middleware(['kyc.verified', 'idempotency']);
        Route::get('{id}/transactions', [CardController::class, 'transactions']);
    });

    Route::prefix('pockets')->middleware('feature:pockets')->group(function () {
        Route::get('/', [PocketController::class, 'index']);
        Route::post('/', [PocketController::class, 'store']);
        Route::patch('{id}', [PocketController::class, 'update']);
        Route::delete('{id}', [PocketController::class, 'destroy']);
        Route::post('{id}/transfer-in', [PocketController::class, 'transferIn'])->middleware(['kyc.verified', 'idempotency']);
        Route::post('{id}/transfer-out', [PocketController::class, 'transferOut'])->middleware(['kyc.verified', 'idempotency']);
        Route::post('{id}/lock', [PocketController::class, 'lock']);
        Route::post('{id}/unlock', [PocketController::class, 'unlock']);
        Route::get('{id}/transactions', [PocketController::class, 'transactions']);
    });

    Route::prefix('beneficiaries')->group(function () {
        Route::get('/', [BeneficiaryController::class, 'index']);
        Route::post('/', [BeneficiaryController::class, 'store']);
    });

    Route::prefix('credit')->middleware('feature:credit')->group(function () {
        Route::get('operators', [CreditController::class, 'operators']);
        Route::post('purchase', [CreditController::class, 'purchase'])->middleware(['kyc.verified', 'idempotency']);
    });

    Route::prefix('insurance')->middleware('feature:insurance')->group(function () {
        Route::get('plans', [InsuranceController::class, 'plans']);
        Route::post('purchase', [InsuranceController::class, 'purchase'])->middleware(['kyc.verified', 'idempotency']);
    });

    // Hors `feature:insurance` : fermer les nouvelles souscriptions ne doit
    // jamais empêcher un client assuré de retrouver son attestation.
    Route::prefix('insurance/policies')->group(function () {
        Route::get('/', [InsuranceController::class, 'policies']);
        Route::get('{id}', [InsuranceController::class, 'show'])->whereUuid('id');
        Route::get('{id}/attestation', [InsuranceController::class, 'attestation'])->whereUuid('id');
    });

    // Billets SunuBRT et TER : catalogue saisi dans le back-office, achat en
    // attente tant qu'aucun opérateur n'est connecté.
    Route::prefix('transport')->middleware('feature:transport')->group(function () {
        Route::get('lines', [TransportController::class, 'lines']);
        Route::post('quote', [TransportController::class, 'quote']);
        Route::post('purchase', [TransportController::class, 'purchase'])->middleware(['kyc.verified', 'idempotency']);
        Route::get('tickets', [TransportController::class, 'tickets']);
    });

    Route::prefix('esim')->middleware('feature:esim')->group(function () {
        Route::get('plans', [EsimController::class, 'plans']);
        Route::post('activate', [EsimController::class, 'activate'])->middleware(['kyc.verified', 'idempotency']);
    });

    Route::prefix('payments')->middleware('feature:payment')->group(function () {
        Route::post('merchants/resolve', [PaymentController::class, 'resolveMerchant']);
        Route::post('merchants/pay', [PaymentController::class, 'payMerchant'])->middleware(['kyc.verified', 'idempotency']);
        Route::post('qr/decode', [PaymentController::class, 'decodeQr']);
        Route::post('qr/confirm', [PaymentController::class, 'confirmQrPayment'])->middleware(['kyc.verified', 'idempotency']);
        Route::get('bills/providers', [PaymentController::class, 'billProviders']);
        Route::get('bills/{provider}/plans', [PaymentController::class, 'billPlans']);
        Route::post('bills/pay', [PaymentController::class, 'payBill'])->middleware(['kyc.verified', 'idempotency']);
        Route::get('bills/{provider}/accounts', [PaymentController::class, 'getBillAccounts']);
        Route::post('bills/{provider}/accounts', [PaymentController::class, 'addBillAccount']);
        Route::post('bills/{provider}/invoice', [PaymentController::class, 'lookupBillInvoice']);
    });

    Route::prefix('pispi')->middleware(['feature:pispi', 'kyc.verified'])->group(function () {
        Route::get('alias', [PispiController::class, 'alias']);
        Route::post('alias', [PispiController::class, 'createAlias']);
        Route::delete('alias', [PispiController::class, 'deleteAlias']);
        Route::get('participants', [PispiController::class, 'participants']);
        Route::post('recipients/resolve', [PispiController::class, 'resolveRecipient']);
        // Recherche groupée des contacts joignables : limitée pour qu'elle ne
        // serve pas à sonder l'annuaire PI-SPI numéro par numéro.
        Route::post('contacts/lookup', [PispiController::class, 'lookupContacts'])
            ->middleware('throttle:pispi-contacts');
        Route::post('transfers/quote', [PispiController::class, 'quote']);
        Route::post('transfers', [PispiController::class, 'send'])->middleware('idempotency');

        Route::get('payment-requests', [PispiController::class, 'paymentRequests']);
        Route::post('payment-requests/{requestId}/quote', [PispiController::class, 'quotePaymentRequest']);
        Route::get('transactions/{transactionId}/correction', [PispiController::class, 'correction']);
        Route::middleware('idempotency')->group(function () {
            Route::post('payment-requests', [PispiController::class, 'createPaymentRequest']);
            Route::post('payment-requests/{requestId}/accept', [PispiController::class, 'acceptPaymentRequest']);
            Route::post('payment-requests/{requestId}/decline', [PispiController::class, 'declinePaymentRequest']);
            Route::post('transactions/{transactionId}/return', [PispiController::class, 'returnFunds']);
            Route::post('transactions/{transactionId}/cancellation', [PispiController::class, 'requestCancellation']);
            Route::post('transactions/{transactionId}/cancellation/accept', [PispiController::class, 'returnFunds']);
            Route::post('transactions/{transactionId}/cancellation/decline', [PispiController::class, 'declineCancellation']);
        });
    });

    Route::get('support/config', [SupportController::class, 'config']);
    Route::post('support/chat', [SupportController::class, 'chat'])
        ->middleware('throttle:support-chat');
});

// Appelé serveur-à-serveur par Orange (OM Pay), jamais par l'app — pas de
// token bearer disponible pour cet appel, doit rester hors du groupe
// `auth:sanctum` ci-dessus.
// Le segment `{token}` est un HMAC lié à la référence du paiement (voir
// OrangeMoneyWebhookToken) : Orange n'envoie ni signature ni jeton documentés,
// donc c'est l'URL de rappel elle-même qui authentifie l'appel.
// Les webhooks gardent leur propre limite et sont exclus du limiteur `api`
// (par IP) : un pic de rappels du prestataire ne doit jamais faire rater
// une confirmation de paiement.
Route::post('webhooks/orange-money/{token}', [OrangeMoneyWebhookController::class, 'handle'])
    ->withoutMiddleware('throttle:api')
    ->middleware('throttle:120,1')
    ->name('orange-money.webhook');

// Idem pour Wave — sa signature (`Wave-Signature`) est vérifiée dans le
// contrôleur lui-même plutôt que via un middleware, faute d'un moyen
// standard de lire le corps brut avant que Laravel ne le parse ailleurs.
Route::post('webhooks/wave', [WaveWebhookController::class, 'handle'])
    ->withoutMiddleware('throttle:api')
    ->middleware('throttle:300,1')
    ->name('wave.webhook');
