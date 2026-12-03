---
target: site public IPCash
total_score: 19
max_score: 36
na_heuristics: 7
p0_count: 2
p1_count: 2
target_identity: "file:/Users/macbookpro/ipcash_backend/resources/views/site/home.blade.php"
target_fingerprint: "sha256:19d9a1d5c62a390e572665d85da1245fb6e4130588935b0be721cc31f841e0e9"
target_path: /Users/macbookpro/ipcash_backend/resources/views/site/home.blade.php
timestamp: 2026-12-01T16-13-49Z
slug: resources-views-site-home-blade-php
---
# Critique du site public IPCash

Method: dual-agent (A: design review · B: detector + browser)

## Score Nielsen (mode Persuade) : 19/36 (53 %, acceptable)
| # | Heuristique | Note | Problème |
|---|---|---|---|
| 1 | Visibilité de l'état | 2 | Badges de téléchargement vers « arrive bientôt », rien ne dit que l'app n'est pas sortie |
| 2 | Langage du monde réel | 2 | « néobanque », « super-app », erreurs en anglais, « ci-contre » faux sur mobile |
| 3 | Contrôle et liberté | 3 | Bandeau défilant qui ne s'arrête qu'au survol |
| 4 | Cohérence | 2 | « Disponible sur Google Play » vs « arrive bientôt », emoji vs SVG, « Se connecter » vers l'admin |
| 5 | Prévention des erreurs | 2 | Téléchargement en cul-de-sac, pas de mention confidentialité au formulaire |
| 6 | Reconnaissance | 3 | Navigation claire |
| 7 | Flexibilité | n/a | Site vitrine |
| 8 | Esthétique minimaliste | 2 | Carte Transfert vide, visuels placeholder, halos génériques |
| 9 | Récupération d'erreur | 1 | Erreurs en anglais, aucun état d'erreur visuel, pas de contact alternatif |
| 10 | Aide | 2 | FAQ de 4 questions dont une fausse |

## Spécificité
Environ 30 % propre à IPCash (principes de sécurité, capture réelle, logos opérateurs). Titre « Votre argent, enfin simple. » vague. Détecteur : 1 gradient-text (home.blade.php:8) ; navigateur : vert #00A05B à 3,4:1, footer h4 à 2,6:1, bouton du formulaire en Arial, dashboard.png 615 Ko, h1→h3 sur Fonctionnalités et Sécurité.

## Problèmes prioritaires
1. [P0] Disponibilité et partenariats annoncés à tort (badges, logos sans légende dont Mixx, FAQ Orange Money/Wave « pris en charge », factures/crédit/eSIM présentés comme disponibles, « néobanque »/« super-app », aucune mention INTERPREST/LIF-BCEAO). /impeccable clarify
2. [P0] Confidentialité et CGU vides alors que le formulaire collecte des données ; pas de mentions légales. /impeccable harden
3. [P1] Règles du site enfreintes : emoji icônes (home.blade.php:107-110), dégradés bleu-violet (titre, section sécurité, halos), pilules 999px, 19+ tirets longs (titres d'onglet, pied de page), contraste du vert 3,4:1 et footer 2,6:1. /impeccable colorize puis /impeccable polish
4. [P1] « Se connecter » vers le back-office du personnel (/admin) dans l'en-tête et le pied de page. /impeccable distill
5. [P2] Formulaire de contact : erreurs en anglais, aucun état d'erreur, bordure 1,2:1, pas de contact alternatif, « ci-contre », bouton en Arial. /impeccable harden

## Personas
Jordan : badge mort, rapport IPCash/Wave flou, « Se connecter » demande un compte personnel. Riley : erreurs en anglais, pages légales vides, aucune identité de société, /admin public. Casey : bouton menu 38×42, liens défilants sans pause au doigt, page de 7 650 px, vert peu lisible au soleil. Utilisateur sénégalais : logos lus comme partenariats, pas de réponse sur l'agrément BCEAO ni sur l'éditeur, frais flous alors que les dépôts sont gratuits.

## Observations mineures
Capture de l'app datée (ancienne carte bleue, tuile « Bank », « Moussa Fall »), carte Transfert vide, visuels pastel au lieu de vraies captures, footer en h4, pas de lien d'évitement, focus peu visible, À propos qui répète Sécurité, logo Mixx de 65 Ko.

## Questions
1. Pourquoi cacher « candidat au LIF-BCEAO, pas encore ouvert » derrière des badges qui font croire au téléchargement ?
2. Une liste d'attente « Prévenez-moi au lancement » plutôt que deux badges morts ?
3. Pourquoi vendre « enfin simple » plutôt que « Pas de fausse réussite » ?
