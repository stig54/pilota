# Pilota

Application privée de gestion locative pour un investisseur : biens en France/Pologne,
locataires et garants, baux et colocation, loyers, paiements partiels, quittances PDF,
dépôts, charges, compteurs, états des lieux avec photos, documents et interventions.
Interface française, identité bleu nuit/sarcelle, actifs locaux sans CDN.

## Installation actuelle

- PHP **8.4.28**, Symfony **8.2.0**, MySQL **8.0.41**, Doctrine ORM 3, EasyAdmin 4 et Twig.
- Application locale : **http://127.0.0.1:8089/**.
- Base applicative : `pilota`, migrations appliquées ; aucun bien ni locataire fictif.
- Compte initial : email provisoire `investisseur@pilota.local`, modifiable dans le profil.
- Mot de passe unique généré : fichier privé `var/private/investor-access`, hors Git.
  Il n'est ni affiché dans le chat ni codé dans les sources.
  Changez-le depuis « Changer le mot de passe » et complétez l'adresse du bailleur
  avant émission d'une quittance.
- Le serveur écoute uniquement sur la boucle locale. Ce serveur PHP intégré n'est
  pas destiné à une exposition publique.

## Installer un autre environnement

Prérequis : PHP >= 8.4, Composer, MySQL, extensions PDO MySQL, BCMath, intl,
mbstring, DOM, fileinfo et GD. La base `pilota` doit déjà exister.

```bash
composer install --no-interaction --no-scripts
php tools/create-local-secret.php
```

Configurer `PILOTA_DATABASE_URL` et `PILOTA_SECRET` par le gestionnaire de secrets
du serveur, ou utiliser les fichiers locaux privés `var/private/database-url`
et `var/private/app-secret`. Le premier contient une URL Doctrine MySQL avec
identifiants et `charset=utf8mb4` ; ne jamais le versionner.

Pour un WSL local, `php tools/configure-mysql.php` peut créer un compte aléatoire
limité à `pilota` et `pilota_test`, avec saisie sécurisée sudo et stockage local
des secrets. Cela nécessite l'autorisation de l'administrateur MySQL ; aucun
accès global au serveur n'est accordé au compte applicatif.

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console assets:install public
php bin/console app:create-investor
APP_ENV=prod APP_DEBUG=0 php -d variables_order=EGPCS \
  -d upload_max_filesize=10M -d post_max_size=12M \
  -S 127.0.0.1:8089 -t public
```

La commande de compte demande un mot de passe masqué, sans valeur par défaut.
La variante `--generated-credentials --email=... --name=...` génère un secret
unique dans le fichier privé d'accès, sans l'afficher.

**Dotenv est désactivé volontairement.** Aucun fichier `.env` n'est nécessaire
au fonctionnement ; les fichiers `.env*` sont ignorés par Git. En HTTP local,
`variables_order=EGPCS` est indispensable pour transmettre `APP_ENV` au Runtime
et éviter de lancer une recette en environnement applicatif par erreur.

Pour un déploiement réel : serveur HTTPS + PHP-FPM, racine web `public/`,
variables d'environnement injectées, `APP_ENV=prod`, `APP_DEBUG=0`,
limites de téléversement cohérentes et compte MySQL d'exécution restreint
à SELECT/INSERT/UPDATE/DELETE, distinct du compte de migrations.

## Premier parcours

1. Compléter le profil bailleur.
2. Ajouter un bien : adresse, pays et devise, acquisition, taxe et assurance.
   Saisir la valeur actuelle estimée dans la devise du bien si elle est connue.
3. Créer le locataire et ses contacts ; joindre ses documents privés.
4. Créer le bail, choisir le bien et les colocataires, dates et montants,
   puis activer le bail. La devise doit correspondre à celle du bien.
5. Générer un mois dans « Échéances et paiements ».
6. Enregistrer les encaissements : reçu pour paiement partiel, quittance après solde.
7. Déclarer les compteurs et saisir les index datés ; consulter les consommations.
8. Saisir les dépenses, affecter les charges récupérables puis régulariser.
9. Créer un état des lieux, ses pièces et photos, puis finaliser et télécharger le PDF.

## Règles financières et documentaires

- Calculs BCMath et DECIMAL, jamais de somme ou conversion implicite EUR/PLN.
- Le tableau de bord présente les prix d'acquisition et les valeurs estimées
  des biens non archivés, par devise, puis par pays et par ville. Les estimations
  manquantes sont signalées ; le prix d'acquisition ne les remplace pas.
- Premier/dernier mois au prorata des jours calendaires ; chaque composante
  est arrondie au centime, à la moitié supérieure. Jour d'échéance plafonné en fin de mois.
- Génération idempotente ; paiement plafonné au solde ; annulation motivée conservée.
- Quittances et états des lieux finalisés : instantanés immuables et PDF conservés.
  Une annulation invalide le téléchargement du document associé.
- Dépôts séparés du loyer ; restitution limitée au solde conservé.
  Un mouvement de dépôt peut être modifié ou supprimé tant que le solde du bail
  reste entre zéro et le dépôt prévu ; chaque suppression est journalisée.
- Révisions futures : aucune échéance déjà générée à partir du mois d'effet.
- Fin de bail modifiable seulement sans recalcul d'échéance déjà émise ;
  le statut « terminé » exige une fin effective. Une fin future conserve le statut actif.
- Régularisations de provisions uniquement, après génération et paiement intégral
  de tous les mois concernés, choix validé pour éviter un double paiement.
  Les dépenses sont affectées explicitement ; périodes déjà finalisées et forfaits refusés.
  Le solde de régularisation est un document de suivi, pas un prélèvement automatique.
- Consommations uniquement entre deux index croissants d'un même compteur :
  aucune interpolation mensuelle, conversion gaz m³/kWh ou tarif inventé.
  Les coûts par intervalle sont variables ; les frais fixes mensuels restent à saisir en dépense.
- Rendement brut indicatif : loyer contractuel courant annualisé hors charges /
  prix et frais d'acquisition. Valeur indisponible si coût incomplet ; pas un rendement net fiscal.
- PDF/JPEG/PNG privés, 10 Mo maximum ; images limitées à 20 millions de pixels.
  Production dans `var/documents/`, recette dans `var/test-documents/`.
  Les photos sont intégrées aux PDF des états des lieux ; originaux conservés.

## Commande mensuelle

```bash
php bin/console app:generate-dues 2027-01
```

Sans argument, le mois courant est utilisé. La commande peut être planifiée par
l'administrateur ; aucun cron global n'a été ajouté au WSL.

## Tests et recette

Une base **distincte** `pilota_test` est obligatoire. Configurer son URL dans
`var/private/test-database-url` ou injecter `PILOTA_DATABASE_URL` pour cette exécution.
Les tests vérifient le nom de base et utilisent des transactions avec rollback,
sans purge de `pilota`.

```bash
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
php bin/phpunit
composer validate --strict
php bin/console lint:container
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
```

`APP_ENV=test php bin/console app:demo --performance` prépare explicitement
100 biens et 1 000 échéances synthétiques dans une base de recette sans compte.
Cette commande refuse les environnements applicatifs ; elle ne purge rien.
Son accès fictif est réservé au test et ne fonctionne pas dans `pilota`.

Recette locale réalisée : parcours navigateur privés, EUR/PLN, PDF téléchargés
et relus, photo intégrée au PDF d'état des lieux, interface 360 px,
navigation clavier, contrastes de référence mesurés et liste filtrée sous 2 secondes.
Ces contrôles ne constituent pas un audit complet ni une certification WCAG.

## Sauvegarde et restauration

Sauvegarder ensemble la base `pilota` et `var/documents/`, avec chiffrement et
accès restreint. Configurer un login MySQL sécurisé avec `mysql_config_editor`
plutôt qu'un mot de passe dans la ligne de commande :

```bash
mysqldump --login-path=pilota --single-transaction --routines --triggers pilota > backup.sql
```

Restaurer d'abord sur une base de restauration dédiée avec le même schéma,
restaurer les documents avec permissions privées, configurer l'URL correspondante,
puis vérifier connexion, compte, dossiers et téléchargements.
Ne pas importer un dump sur une base contenant des données sans validation préalable.
Les fichiers de configuration privés doivent être gérés séparément et exclus du dépôt.

## Limites assumées

Un investisseur, biens loués intégralement ; pas de portail locataire,
signature électronique qualifiée, synchronisation bancaire, paiement en ligne,
envoi email automatique, conversion de devises, fiscalité nationale automatisée
ni indexation réglementaire automatique.

Les contrats signés peuvent être importés. Les fiches, quittances et états des lieux
sont des documents de gestion originaux : aucune certification juridique France/Pologne
n'est revendiquée. Faire valider les modèles et règles de récupération des charges
par un professionnel avant usage contractuel.

Cadrage détaillé dans [la spécification](specs/001-pilota-gestion-locative/spec.md),
[le plan](specs/001-pilota-gestion-locative/plan.md) et
[les tâches](specs/001-pilota-gestion-locative/tasks.md).
