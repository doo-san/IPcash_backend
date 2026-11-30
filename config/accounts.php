<?php

return [
    // Durée de conservation des données légales d'un compte clôturé
    // (identité, pièces KYC, transactions) : loi uniforme UEMOA LBC/FT.
    // À confirmer par la conformité.
    'closed_retention_years' => (int) env('CLOSED_ACCOUNT_RETENTION_YEARS', 10),

    // Code secret : nombre d'erreurs avant verrouillage et durée du
    // verrouillage. Une seule règle pour tout le parcours : le serveur
    // l'applique à la connexion et l'app la lit dans `GET /config` pour le
    // déverrouillage local, afin que le client ne voie jamais deux règles.
    'pin_max_attempts' => 5,
    'pin_lockout_minutes' => 15,
];
