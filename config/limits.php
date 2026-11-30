<?php

// Paliers de plafond d'un compte. Chaque palier a deux bornes distinctes,
// réglées dans l'admin (Réglages de l'application, champs
// `limit_tier_N_holdings_xof` et `limit_tier_N_monthly_xof` de
// config/app_config.php, où se trouvent aussi les valeurs par défaut) :
// - le solde détenu (compte, poches, cartes, sous-comptes en devises convertis) ;
// - le cumul des opérations du mois calendaire.
// Palier 1 à l'ouverture ; les suivants sont accordés par un administrateur
// sur demande du client.
return [
    'tiers' => [1, 2, 3],

    // Plafonds légaux UMOA (Instruction BCEAO n° 020 du 8 octobre 2026, qui
    // modifie l'Instruction n° 008-05-2015, en vigueur le 2 novembre 2026),
    // par client identifié et par émetteur. Aucun palier ne peut les dépasser.
    'regulatory_max_holdings_xof' => 4_000_000,
    'regulatory_max_monthly_xof' => 15_000_000,
];
