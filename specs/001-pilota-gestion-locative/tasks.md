# Tâches — Pilota

Statut : 21/21 tâches réalisées ; contrôles de recette locale passés.

## Socle et domaine

- [x] T01 Initialiser Symfony 8.2 via Composer, dépendances compatibles, Git ignore, exemples de configuration dans le README et documentation de démarrage.
- [x] T02 Créer authentification privée, commande interactive de compte et profil bailleur. Dépend de T01.
- [x] T03 Créer modèle Doctrine, validations, contraintes et migrations MySQL pour le périmètre de la spécification. Dépend de T01.
- [x] T04 Implémenter gestion des biens, locataires, contacts, baux, colocation et archivage protégé. Dépend de T02, T03.
- [x] T05 Implémenter décimales exactes, échéances idempotentes, prorata, révisions futures, dépôts, paiements et annulations auditées. Dépend de T04.
- [x] T06 Implémenter quittances/reçus PDF versionnés et numérotés, instantanés, annulation et éligibilité. Dépend de T05.
- [x] T07 Implémenter dépenses, compteurs, relevés, coûts indicatifs, allocations et régularisations sans double compte. Dépend de T04, T05.
- [x] T08 Implémenter états des lieux par pièce, comparaison entrée/sortie, finalisation versionnée et PDF. Dépend de T04, T07, T09.
- [x] T09 Implémenter stockage privé et téléchargements protégés PDF/JPEG/PNG, contrôles MIME/taille. Dépend de T02, T03.
- [x] T10 Implémenter tâches/interventions, indicateurs séparés EUR/PLN, filtres paginés et CSV sûr. Dépend de T05, T07.
- [x] T11 Ajouter tests unitaires et fonctionnels ciblés sur les règles métier et accès privés. Dépend de T04, T05, T06, T07, T08, T09, T10.

## Interface

- [x] T21 Keep the dashboard layout on custom pages, forms and domain errors.
  Preserve existing URLs and verify sidebar consistency in WebTest. Depends on T12.

- [x] T12 Créer layout Twig, navigation responsive, CSS local et fragments communs conformes à la charte. Dépend de T01, T02.
- [x] T13 Réaliser les pages et formulaires biens, locataires, baux, profil, listes filtrées, erreurs et états vides. Dépend de T04, T12.
- [x] T14 Réaliser parcours échéances, paiements, dépôts, quittances, charges, compteurs, régularisations et tableau de bord. Dépend de T05, T06, T07, T10, T12.
- [x] T15 Réaliser états des lieux, photos, documents et tâches/interventions. Dépend de T08, T09, T10, T12.

## Mise en service et validation

- [x] T16 Configurer accès MySQL privé, vérifier version serveur et appliquer migrations sans purge. Dépend de T03 et de la disponibilité des identifiants locaux.
- [x] T17 Valider Composer, syntaxe PHP, conteneur, Twig/YAML, actifs, schéma et tests ; vérifier contraintes et persistance sur MySQL de test séparé. Dépend de T11, T13, T14, T15, T16.
- [x] T18 Effectuer recette navigateur France/EUR et Pologne/PLN, téléchargements PDF, accès anonyme refusé, mobile, clavier et mesure SC-06. Dépend de T17.
- [x] T19 Contrôler directement fidélité à la charte, contrastes et accessibilité des parcours clés, corriger les écarts et rejouer les parcours concernés. Dépend de T18.
- [x] T20 Finaliser documentation installation, commande mensuelle, sauvegarde/restauration, limites et rapport de validation ; synchroniser état et tâches. Dépend de T19.

## Preuves et limites de validation

- T21: 8 web tests, 141 assertions. All six menu destinations use the dashboard
  sidebar on desktop and at 360 px. No extra header, horizontal page overflow,
  unlabelled form inputs or browser errors were found in these checks.

- 16 tests, 111 assertions, sur MySQL de test ; aucun rollback ni purge dans `pilota`.
- 18 routes vérifiées dans Chromium ; aucune erreur navigateur ; mobile 360 px et clavier.
- Jeu de recette : 100 biens, 1 000 échéances ; liste filtrée mesurée à 84 ms (seuil 2 s).
- Quittance EUR et reçu partiel PLN téléchargés et relus ; photographie intégrée au PDF d'état des lieux.
- Contrastes de référence : logo 13,13:1, texte secondaire 5,88:1, bouton principal 13,13:1.
- Connexion réelle sur le serveur local sans debug ; base applicative sans biens fictifs.
- Déviation T19 : Designer+ n'a pas pu exécuter l'implémentation/audit sans CDN ;
  réalisation et contrôles directs, sans prétendre à une certification WCAG ou juridique.
