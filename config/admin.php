<?php

return [
    // Double authentification (code TOTP) exigée à chaque connexion au
    // back-office. Activée par défaut en production uniquement.
    'two_factor_required' => (bool) env('ADMIN_2FA_REQUIRED', env('APP_ENV') === 'production'),
];
