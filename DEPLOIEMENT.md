# Déploiement en production

L'image `Dockerfile` (FrankenPHP, PHP 8.4) sert l'API, le back-office et le site.
La même image tourne en **deux services** :

| Service | `CONTAINER_ROLE` | Rôle |
|---|---|---|
| web | `web` (par défaut) | Applique les migrations, puis sert l'application sur `$PORT` |
| scheduler | `scheduler` | Lance les tâches planifiées : finalisation des retraits Wave (5 min), sauvegardes, purge des comptes clôturés |

Sur Railway : créer les deux services depuis ce dépôt (`railway.json` sélectionne le Dockerfile), en ajoutant `CONTAINER_ROLE=scheduler` au second. Le point de contrôle de santé est `/up`.

## Variables d'environnement

Obligatoires :

| Variable | Valeur |
|---|---|
| `APP_KEY` | `php artisan key:generate --show`, **identique sur les deux services** |
| `APP_URL` | `https://api.ipcash.sn` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` (déjà fixés dans l'image) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Base MySQL ou PostgreSQL gérée (jamais SQLite en production) |
| `TRUSTED_PROXIES` | `*` si l'application n'est joignable qu'à travers le proxy de l'hébergeur |
| `FILES_DISK_DRIVER` + `FILES_S3_KEY`, `FILES_S3_SECRET`, `FILES_S3_REGION`, `FILES_S3_BUCKET` (+ `FILES_S3_ENDPOINT` hors AWS) | `s3` : pièces d'identité et attestations dans un bucket **privé** |
| `BACKUP_DISK_DRIVER` + `BACKUP_S3_*` | `s3` : sauvegardes dans un **autre** bucket que les fichiers |
| `BACKUP_ARCHIVE_PASSWORD` | Mot de passe de chiffrement des sauvegardes, à conserver hors du serveur |
| `SENTRY_LARAVEL_DSN` | Suivi des erreurs |

Selon les services ouverts : clés Wave et Orange Money (saisies dans l'admin, chiffrées en base), `ANTHROPIC_API_KEY` pour l'assistant de support, configuration mail.

`ADMIN_2FA_REQUIRED` n'a pas besoin d'être renseignée : la double authentification du back-office est active d'office en production. En cas de téléphone perdu : `php artisan admin:reset-two-factor email@exemple.sn`.

## Avant d'ouvrir l'application

1. Désactiver dans l'admin (Réglages de l'application) les services sans partenaire branché.
2. Calculer l'empreinte de la clé publique du certificat de `api.ipcash.sn` et la renseigner, avec une clé de secours, dans `CERTIFICATE_PINS` de `config/prod.json` côté application mobile :

   ```
   openssl s_client -connect api.ipcash.sn:443 -servername api.ipcash.sn </dev/null 2>/dev/null \
     | openssl x509 -pubkey -noout | openssl pkey -pubin -outform der \
     | openssl dgst -sha256 -binary | base64
   ```

3. Vérifier qu'une sauvegarde puis sa restauration de test réussissent (`php artisan backup:run`, `php artisan backup:verify-restore`).
