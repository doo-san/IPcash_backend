<?php

// Réglages de l'application mobile modifiables depuis l'admin ("Réglages de
// l'application", App\Filament\Pages\AppConfigPage), stockés dans
// `app_settings` et lus via App\Support\AppConfig. Un champ absent de la
// base retombe sur son `default`. Chaque réglage ajouté ici doit être
// réellement appliqué par l'API (voir les tests) : pas de bouton sans effet.
//
// types : text, integer, toggle, textarea.
return [
    'general' => [
        'label' => 'Général',
        'fields' => [
            'support_phone_number' => [
                'label' => "Numéro d'appel du support",
                'type' => 'text',
                'default' => '+221338000000',
            ],
        ],
    ],

    'limits' => [
        'label' => 'Limites',
        'fields' => [
            'transfer_min_amount_xof' => [
                'label' => "Montant minimum d'un transfert (F)",
                'type' => 'integer',
                'default' => 5,
                'min' => 1,
            ],
            // Plafonds des paliers (voir config/limits.php et AccountLimits) :
            // solde maximum et cumul mensuel, chacun strictement croissant
            // d'un palier à l'autre et jamais au-dessus du plafond légal BCEAO.
            'limit_tier_1_holdings_xof' => [
                'label' => 'Palier 1 : solde maximum (F)',
                'type' => 'integer',
                'default' => 200_000,
                'min' => 1,
                'max' => 4_000_000,
            ],
            'limit_tier_1_monthly_xof' => [
                'label' => 'Palier 1 : opérations par mois (F)',
                'type' => 'integer',
                'default' => 200_000,
                'min' => 1,
                'max' => 15_000_000,
                'help' => "Cumul des entrées et sorties d'argent du mois calendaire.",
            ],
            'limit_tier_2_holdings_xof' => [
                'label' => 'Palier 2 : solde maximum (F)',
                'type' => 'integer',
                'default' => 2_000_000,
                'min' => 1,
                'max' => 4_000_000,
                'gt' => 'limit_tier_1_holdings_xof',
            ],
            'limit_tier_2_monthly_xof' => [
                'label' => 'Palier 2 : opérations par mois (F)',
                'type' => 'integer',
                'default' => 2_000_000,
                'min' => 1,
                'max' => 15_000_000,
                'gt' => 'limit_tier_1_monthly_xof',
            ],
            'limit_tier_3_holdings_xof' => [
                'label' => 'Palier 3 : solde maximum (F)',
                'type' => 'integer',
                'default' => 4_000_000,
                'min' => 1,
                'max' => 4_000_000,
                'gt' => 'limit_tier_2_holdings_xof',
                'help' => 'Plafond légal BCEAO : 4 000 000 F détenus par client identifié (Instruction n° 020 du 8 octobre 2026).',
            ],
            'limit_tier_3_monthly_xof' => [
                'label' => 'Palier 3 : opérations par mois (F)',
                'type' => 'integer',
                'default' => 10_000_000,
                'min' => 1,
                'max' => 15_000_000,
                'gt' => 'limit_tier_2_monthly_xof',
                'help' => 'Plafond légal BCEAO : 15 000 000 F de rechargements par mois.',
            ],
        ],
    ],

    'maintenance' => [
        'label' => 'Maintenance',
        'fields' => [
            'maintenance_enabled' => [
                'label' => "Mettre l'application en maintenance",
                'type' => 'toggle',
                'default' => false,
            ],
            'maintenance_message' => [
                'label' => 'Message affiché aux clients',
                'type' => 'textarea',
                'default' => '',
            ],
        ],
    ],

    'versions' => [
        'label' => "Version minimale de l'application",
        'fields' => [
            'min_app_version_ios' => [
                'label' => 'iOS (ex. 1.2.0)',
                'type' => 'text',
                'default' => '',
            ],
            'min_app_version_android' => [
                'label' => 'Android (ex. 1.2.0)',
                'type' => 'text',
                'default' => '',
            ],
        ],
    ],

    // Chaque service désactivé renvoie 403 FEATURE_DISABLED sur toutes ses
    // routes (voir EnsureFeatureEnabled et routes/api.php).
    'features' => [
        'label' => 'Services',
        'fields' => [
            'feature_transfer_enabled' => ['label' => 'Transfert d\'argent', 'type' => 'toggle', 'default' => true],
            'feature_cashio_enabled' => ['label' => 'Dépôt, retrait et XChange', 'type' => 'toggle', 'default' => true],
            'feature_cashchange_enabled' => ['label' => 'CashChange (sous-comptes devise)', 'type' => 'toggle', 'default' => true],
            'feature_payment_enabled' => ['label' => 'Paiement (factures, QR, marchands)', 'type' => 'toggle', 'default' => true],
            'feature_credit_enabled' => ['label' => 'Crédit téléphonique', 'type' => 'toggle', 'default' => true],
            'feature_esim_enabled' => ['label' => 'eSIM', 'type' => 'toggle', 'default' => true],
            'feature_insurance_enabled' => ['label' => 'Assurance', 'type' => 'toggle', 'default' => true],
            'feature_card_enabled' => ['label' => 'Carte prépayée', 'type' => 'toggle', 'default' => true],
            'feature_pockets_enabled' => ['label' => "Poches d'épargne", 'type' => 'toggle', 'default' => true],
            // Fermé par défaut : aucun participant PI-SPI n'est connecté.
            // Fermé par défaut : aucun opérateur de transport n'est connecté.
            'feature_transport_enabled' => ['label' => 'Billets SunuBRT et TER (aucun opérateur connecté)', 'type' => 'toggle', 'default' => false],
            'feature_pispi_enabled' => ['label' => 'PI-SPI (aucun participant connecté)', 'type' => 'toggle', 'default' => false],
            // Pas un service : le droit d'afficher les logos PI-SPI dans l'app.
            // À n'ouvrir qu'avec l'autorisation écrite de la BCEAO.
            'feature_pispiLogo_enabled' => ['label' => 'Logos PI-SPI (autorisation écrite de la BCEAO requise)', 'type' => 'toggle', 'default' => false],
        ],
    ],

    // Mentions imprimées sur chaque attestation d'assurance émise (voir
    // InsurancePolicyService). Vides par défaut, volontairement : la
    // validation d'un contrat est refusée tant qu'elles ne sont pas toutes
    // renseignées — jamais d'attestation avec un assureur ou un agrément
    // inventé. Non exposées à l'app (absentes de AppConfig::publicPayload).
    'insurance' => [
        'label' => 'Assurance (mentions de l\'attestation)',
        'fields' => [
            'insurance_insurer_name' => [
                'label' => 'Compagnie d\'assurance (porteuse du risque)',
                'type' => 'text',
                'default' => '',
            ],
            'insurance_intermediary_name' => [
                'label' => 'Intermédiaire (raison sociale d\'IPCash)',
                'type' => 'text',
                'default' => '',
            ],
            'insurance_agreement_number' => [
                'label' => 'Numéro d\'agrément de l\'intermédiaire',
                'type' => 'text',
                'default' => '',
            ],
            'insurance_guarantees' => [
                'label' => 'Garanties couvertes (texte imprimé)',
                'type' => 'textarea',
                'default' => '',
            ],
        ],
    ],
];
