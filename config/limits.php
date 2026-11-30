<?php

// Plafonds par palier, en XOF : chaque montant borne à la fois le solde
// détenu (compte, poches, cartes, sous-comptes en devises convertis) et le
// cumul des opérations du mois calendaire. Palier 1 à l'ouverture ; les
// paliers suivants sont accordés par un administrateur sur demande du client.
//
// Les montants se règlent dans l'admin (Réglages de l'application, champs
// `limit_tier_N_xof` de config/app_config.php) ; ceux-ci ne sont que les
// valeurs par défaut et la liste des paliers.
return [
    'tiers' => [
        1 => 200_000,
        2 => 2_000_000,
        3 => 4_000_000,
    ],

    // Plafond légal des avoirs en monnaie électronique par client identifié
    // et par émetteur dans l'UMOA : 4 000 000 F depuis le 2 novembre 2026
    // (Instruction BCEAO n° 020 du 8 octobre 2026, qui modifie l'Instruction
    // n° 008-05-2015). Aucun palier ne peut dépasser ce montant.
    'regulatory_max_holdings_xof' => 4_000_000,
];
