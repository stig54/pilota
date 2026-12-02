# Plan technique — Pilota

Statut : validé ; implémentation et recette locale réalisées.

## Environnement et choix

- PHP installé vérifié : 8.4.28 ; Composer 2.8.4 ; PDO MySQL, intl, mbstring,
  bcmath, DOM, GD et ZIP disponibles.
- Cible : Symfony 8.2 stable, compatible PHP >= 8.4, selon
  [les versions officielles](https://symfony.com/releases), consultées le 2026-12-02.
- Utiliser Composer pour vérifier la disponibilité effective des paquets avant de
  figer les dépendances ; signaler toute incompatibilité, sans rétrograder silencieusement.
- Application monolithique Symfony / Twig, Doctrine ORM et migrations, Symfony
  Forms/Validator/Security, AssetMapper, CSS/JS locaux ; pas de SPA ni de CDN.
- Ajustement d'implémentation : EasyAdmin 4.29 fournit les écrans CRUD Symfony Forms/Twig
  et ses actifs locaux ; les parcours financiers et documentaires restent spécifiques.
  Pas d'AssetMapper nécessaire pour ces actifs statiques.
- MySQL à `127.0.0.1:3306`, base `pilota` annoncée vierge ; version serveur et
  connexion à vérifier via configuration locale avant migration.
- PDF via bibliothèque Composer maintenue compatible ; PHPUnit pour tests.
- Identité et classes définies dans [design-tokens.md](design-tokens.md)
  et [ui-inventory.md](ui-inventory.md).

## Architecture

Contrôleurs minces, formulaires Symfony, entités/repositories Doctrine et services
métier ciblés : génération d'échéances, paiements, quittances, consommations,
régularisations et finalisation d'états des lieux.
Fragments Twig partagés pour navigation, actions, filtres, tableaux et erreurs.
Pas de couche API ni d'abstraction générique CRUD supplémentaire.

L'adresse structurée appartient au bien ; les multiples adresses du portefeuille
ne nécessitent pas un module d'adresses multiples par bien. Ce point précise
l'inventaire UI prévisionnel.

## Modèle et invariants

- Entités : Investor, Property, Tenant, Lease,
  RentRevision, RentDue, Payment, DepositMovement, Receipt, Expense,
  ExpenseAllocation, ChargeSettlement, Meter, MeterReading, Inspection,
  InspectionRoom, Document, Task et AuditEvent.
- Contacts/garant portés par Tenant et parties via la relation Lease/Tenant,
  sans classes supplémentaires inutiles ; Document lié aussi aux dépenses.
- Montants stockés en DECIMAL(14,2), index en DECIMAL(16,3), tarifs en DECIMAL(14,6).
  Calcul avec BCMath, jamais avec float ; arrondi financier explicite à deux décimales.
- Devise portée par le bien et figée dans le bail, échéance et document ;
  validations de cohérence à toutes les frontières.
- Dates métier en date civile, horodatages techniques en UTC ; UTF-8 utf8mb4.
- Contrainte unique bail/mois, compteur/date et numéro de document.
- Transactions et verrouillage du bail pour activation/chevauchements ;
  verrouillage de l'échéance pour paiement, annulation et émission de quittance.
- Le solde est calculé depuis paiements valides ; pas de statut financier arbitraire.
- Génération mensuelle idempotente par bouton et commande à planifier ; aucun cron
  global ajouté au WSL sans accord.
- Prorata : calculer le total puis arrondir chaque composante selon une règle documentée ;
  les tests vérifieront somme loyer + charges et dernier jour de février.
- Révisions futures datées ; dépôt séparé ; corrections conservées et motivées.
- Une quittance contient un instantané financier et des parties, conservé avec le PDF.
- Les relevés voisins encadrent un nouvel index ; remplacement par nouveau compteur.
- Les dépenses allouées et provisions payées alimentent les régularisations ;
  aucune double allocation ni prise en compte d'un forfait.
- Régularisation uniquement après génération et paiement intégral des échéances
  de la période, choix utilisateur confirmé pendant la recette.
- États des lieux : brouillon modifiable, versions finalisées immuables.

## Sécurité et données privées

- Compte créé par commande interactive Symfony, mot de passe haché ;
  aucune identité ni mot de passe par défaut, aucune inscription publique.
- Routes de connexion seules publiques ; CSRF et limitation des tentatives.
- Documents stockés hors `public/`, noms aléatoires, MIME contrôlé côté serveur,
  limite 10 Mo et réponse en téléchargement après contrôle d'accès.
- PDF sans accès distant ni chemin arbitraire, templates échappés.
- `.env.local` ignoré, configuration exemple sans secrets ; aucun secret dans logs/tests.
- Erreurs de connexion explicites ; ne jamais basculer automatiquement vers SQLite.
- Fixtures uniquement synthétiques, chargées explicitement en environnement de test/démo.
- Archivage et journal des modifications sensibles ; pas de suppression d'historique.
- Documentation de sauvegarde MySQL + documents, restauration et limites réglementaires.

## Interface et pages

Custom pages use the EasyAdmin layout and the dashboard menu. AdminRoute attributes
provide the dashboard context. Route aliases preserve existing names and URLs. The shared
base template preserves the skip link and footer. Web tests compare the sidebar
and menu links with the dashboard, including forms and domain errors.

Connexion, tableau de bord, biens et fiches, locataires et fiches, baux,
échéances/paiements, quittances, charges/compteurs, états des lieux, documents,
tâches/interventions, profil bailleur.
Formulaires complets avec champs requis minimaux et sections facultatives :
coordonnées, acquisition, assurance, garanties, modalités du bail.
Navigation responsive, listes paginées, statuts textuels, montants localisés.

## Tests et recette

1. Tests unitaires métier : décimales/prorata, paiement partiel et annulation,
   quittance, révisions, consommations rétroactives et régularisation.
2. Tests fonctionnels : authentification, CSRF, CRUD lié, fichiers privés,
   exports et archivage protégé.
3. Tests d'intégration MySQL sur base de test séparée : migrations, contraintes,
   transactions, idempotence ; ne jamais purger la base `pilota` pour tester.
4. Validation Composer, syntaxe PHP, lint conteneur/Twig/YAML, schéma Doctrine,
   compilation AssetMapper et suite PHPUnit. Pas de nouveau linter sans nécessité.
5. Recette navigateur : parcours complet EUR et PLN, PDF téléchargé et relu,
   données persistantes après redémarrage, erreurs de formulaires, clavier et mobile.
6. Audit final du design par Designer+ avec corrections ciblées ; contrôler réellement
   les contrastes et la présence des éléments, sans annoncer une certification.
   Déviation d'exécution : Designer+ n'a pas pu implémenter/auditer cette identité sans CDN.
   L'implémentation et les contrôles de charte, contrastes et navigateur ont donc été réalisés directement.
7. Mesure SC-06 sur données synthétiques uniquement en base de recette séparée.

## Livraison et points d'arrêt

- Première pause obligatoire : approbation de ce plan et de [tasks.md](tasks.md).
- Après approbation : socle et domaine backend, interface, puis recette complète.
- Identifiants MySQL à saisir dans une configuration locale privée ou via saisie
  sécurisée ; ne pas les demander dans le chat.
- Si la base n'est pas accessible, livrer le code testé autant que possible et
  signaler explicitement que la recette MySQL et la mise en service restent bloquées.
- Aucun push GitHub, déploiement public ni modification système globale implicite.
