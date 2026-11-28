<?php

// Plafonds par palier, en XOF : chaque montant borne à la fois le solde
// détenu (compte, poches, cartes, sous-comptes en devises convertis) et le
// cumul des opérations du mois calendaire. Palier 1 à l'ouverture ; les
// paliers suivants sont accordés par un administrateur sur demande du client.
return [
    'tiers' => [
        1 => 200_000,
        2 => 2_000_000,
        3 => 10_000_000,
    ],
];
