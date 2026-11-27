<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Pièces KYC (pièce d'identité, selfie) — disque dédié et séparé du
        // `local` générique pour qu'une règle de sécurité (rétention,
        // chiffrement du volume, etc.) puisse un jour cibler ce disque
        // précisément. Jamais public : `visibility: private` + `serve: true`
        // fait servir les fichiers via une route Laravel dédiée
        // (`storage.kyc`, signature + expiration obligatoires, voir
        // `ServeFile`), jamais par un chemin direct. `url` doit être distinct
        // de celui du disque `local` (sinon Laravel refuse de démarrer :
        // deux disques servis ne peuvent pas partager le même préfixe
        // d'URL). Les liens affichés dans l'admin sont générés à la demande
        // par `ImageEntry::visibility('private')` (voir
        // `KycDocumentResource`), valables 5 minutes.
        // En production, un serveur sans disque persistant (Railway, conteneur)
        // perdrait ces fichiers à chaque redéploiement : FILES_DISK_DRIVER=s3
        // les place dans un bucket privé (FILES_S3_*), sous le préfixe `kyc/`.
        'kyc' => env('FILES_DISK_DRIVER', 'local') === 's3' ? [
            'driver' => 's3',
            'key' => env('FILES_S3_KEY'),
            'secret' => env('FILES_S3_SECRET'),
            'region' => env('FILES_S3_REGION'),
            'bucket' => env('FILES_S3_BUCKET'),
            'endpoint' => env('FILES_S3_ENDPOINT'),
            'use_path_style_endpoint' => env('FILES_S3_PATH_STYLE', false),
            'root' => 'kyc',
            'visibility' => 'private',
            'throw' => false,
            'report' => true,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/private/kyc'),
            'url' => '/kyc-storage',
            'serve' => true,
            'visibility' => 'private',
            'throw' => false,
            'report' => false,
        ],

        // Attestations d'assurance émises (PDF). Jamais servi par une URL :
        // le client les télécharge via `GET /insurance/policies/{id}/
        // attestation` (authentifié, limité à ses propres contrats) et
        // l'admin depuis `InsurancePolicyResource`.
        'insurance' => env('FILES_DISK_DRIVER', 'local') === 's3' ? [
            'driver' => 's3',
            'key' => env('FILES_S3_KEY'),
            'secret' => env('FILES_S3_SECRET'),
            'region' => env('FILES_S3_REGION'),
            'bucket' => env('FILES_S3_BUCKET'),
            'endpoint' => env('FILES_S3_ENDPOINT'),
            'use_path_style_endpoint' => env('FILES_S3_PATH_STYLE', false),
            'root' => 'insurance',
            'visibility' => 'private',
            'throw' => false,
            'report' => true,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/private/insurance'),
            'visibility' => 'private',
            'throw' => false,
            'report' => false,
        ],

        // Sauvegardes chiffrées (config/backup.php). En production, à placer
        // hors du serveur sauvegardé : BACKUP_DISK_DRIVER=s3 + BACKUP_S3_*.
        'backups' => env('BACKUP_DISK_DRIVER', 'local') === 's3' ? [
            'driver' => 's3',
            'key' => env('BACKUP_S3_KEY'),
            'secret' => env('BACKUP_S3_SECRET'),
            'region' => env('BACKUP_S3_REGION'),
            'bucket' => env('BACKUP_S3_BUCKET'),
            'endpoint' => env('BACKUP_S3_ENDPOINT'),
            'use_path_style_endpoint' => env('BACKUP_S3_PATH_STYLE', false),
            'throw' => true,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/backups'),
            'visibility' => 'private',
            'throw' => true,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
