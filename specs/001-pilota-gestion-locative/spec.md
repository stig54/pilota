# Pilota — Gestion locative France / Pologne

Date : 2026-12-02  
Statut : validé et implémenté ; recette locale réalisée.

## Objectif

Permettre à un investisseur de gérer ses maisons et appartements, leurs locataires,
contrats, états des lieux, loyers, quittances et charges dans une application privée.
Les biens peuvent être situés à des adresses et dans des villes différentes,
en France ou en Pologne ; leurs montants sont exprimés en EUR ou PLN.

## Scénarios utilisateurs et critères d'acceptation

### 1. Constituer le patrimoine et les dossiers locataires — P1

- Créer un appartement à Paris en EUR et une maison à Kraków en PLN.
- Renseigner les adresses, caractéristiques, acquisition, taxe foncière et assurance.
- Créer un locataire, ses coordonnées, contacts utiles et pièces justificatives.
- Modifier et rechercher les fiches ; archiver sans perdre les historiques associés.
- Vérifier que les noms accentués et codes postaux français/polonais sont conservés.

### 2. Suivre un bail et ses paiements — P1

- Associer un bien à un ou plusieurs locataires, définir dates, loyer, charges et dépôt.
- Générer les échéances d'une période explicite, sans doublon en cas de répétition.
- Pour 800,00 de loyer et 100,00 de provisions, enregistrer 400,00 puis 500,00 :
  le solde passe de 900,00 à 500,00 puis 0,00 dans la devise du bail.
- Le premier paiement permet un reçu partiel, pas une quittance ; le second permet une quittance PDF.
- Conserver un document émis avec les coordonnées et montants d'origine,
  même après modification du locataire ou du bien.

### 3. Suivre les charges et consommations — P1

- Déclarer des compteurs d'électricité, de gaz et d'eau froide avec identifiant et unité.
- Saisir les index datés et visualiser la différence entre deux relevés.
- Des relevés 1 250,500 et 1 282,750 m³ donnent 32,250 m³ consommés.
- Sans deux relevés valides, afficher une consommation indisponible, pas zéro.
- Renseigner les dépenses et, si nécessaire, le tarif unitaire et les frais fixes.
- Calculer une régularisation sur une période explicite : charges récupérables
  affectées au bail moins provisions réellement payées, sans double comptage.

### 4. Réaliser les états des lieux — P1

- Créer une entrée et une sortie associées à un bail.
- Décrire chaque pièce, équipements, état, observations, clés et relevés de compteurs.
- Joindre des photos ; comparer entrée et sortie ; exporter un PDF.
- Finaliser une version datée non modifiable ; une correction produit une nouvelle version.
- Conserver les noms des parties et éventuels documents signés importés.

### 5. Piloter la gestion courante — P2

- Consulter occupation, loyers dus/encaissés, retards, dépenses et rentabilité indicative.
- Filtrer par pays, ville, bien, devise, période et statut.
- Afficher deux synthèses financières distinctes EUR et PLN.
- Suivre assurances, fins de bail, travaux, tâches et révisions manuelles de loyer.
- Exporter les données financières en CSV avec devise, période et catégorie.

## Exigences fonctionnelles

| ID | Exigence vérifiable |
| --- | --- |
| FR-01 | Connexion/déconnexion privée ; création du compte investisseur sans inscription publique. |
| FR-02 | Profil bailleur : nom ou raison sociale, adresse et coordonnées utilisées dans les documents. |
| FR-03 | Biens : nom, type, adresse structurée, ville, code postal, pays FR/PL, devise EUR/PLN, surface, pièces, description et statut d'archivage. |
| FR-04 | Acquisition : date, prix et frais ; taxe foncière annuelle ; assurance : assureur, référence, coût annuel, date d'échéance. Les valeurs inconnues restent distinctes de zéro. |
| FR-05 | Locataires : nom, prénom, email/téléphone facultatifs, adresse actuelle, date de naissance facultative, profession facultative, notes de gestion et contact/garant facultatif. Aucun identifiant national obligatoire. |
| FR-06 | Baux : bien, locataires, type vide/meublé/autre, début/fin, jour d'échéance, loyer, provisions ou forfait de charges, dépôt et statut brouillon/actif/terminé. |
| FR-07 | Refuser dates incohérentes et chevauchement de baux actifs sur un bien loué intégralement ; colocation via plusieurs locataires d'un même bail. |
| FR-08 | Génération des échéances depuis l'interface et par commande planifiable ; unicité bail/mois ; aucun mois hors des dates du bail. |
| FR-09 | Premier/dernier mois : prorata journalier explicite selon jours calendaires ; jour d'échéance plafonné au dernier jour du mois. |
| FR-10 | Paiements datés affectés à une échéance : montant positif, moyen et référence ; total plafonné au solde, même devise ; paiements partiels et annulations motivées conservés. |
| FR-11 | Quittance PDF uniquement pour une échéance soldée, positive ; reçu partiel distinct ; numérotation unique et instantané immuable des données. |
| FR-12 | Dépôt de garantie suivi séparément du loyer : reçu/restitution et solde, jamais compté comme loyer encaissé. |
| FR-13 | Dépenses : bien, date/période, catégorie, montant, devise et justificatif ; récupération explicitement renseignée, jamais déduite automatiquement du pays. |
| FR-14 | Compteurs : bien, identifiant, énergie, unité kWh/m³, dates de mise en service/retrait ; relevés décimaux datés, non négatifs, uniques par compteur/date. |
| FR-15 | Refuser les index décroissants ; un remplacement crée un nouveau compteur, sans différence entre les deux compteurs. Vérifier les relevés voisins lors d'un ajout rétroactif. |
| FR-16 | Consommation mesurée uniquement entre relevés ; coût indicatif au tarif renseigné. Ne pas inventer d'index mensuel ni convertir automatiquement gaz m³ en kWh. |
| FR-17 | Suivi mensuel des dépenses et relevés ; charges récupérables affectées explicitement aux baux ; régularisation uniquement pour les provisions, jamais pour un forfait. |
| FR-18 | Régularisations traçables avec période, postes et provisions payées ; empêcher une même affectation d'être régularisée deux fois. Pour cette version, toutes les échéances de la période doivent être générées et intégralement payées avant finalisation, choix confirmé par l'utilisateur. |
| FR-19 | États des lieux entrée/sortie : pièces, équipements, état, notes, clés, relevés, photos, noms des parties, finalisation versionnée et PDF. |
| FR-20 | Documents privés PDF/JPEG/PNG, maximum 10 Mo par fichier, téléchargements authentifiés et rattachement au dossier ; aucun chemin public direct. |
| FR-21 | Tableau de bord par devise avec période explicite : dû, encaissé, impayé, dépenses ; occupation = biens avec bail actif / biens non archivés à la date sélectionnée. |
| FR-22 | Rendement brut indicatif = loyer hors charges annualisé / (prix + frais d'acquisition), par bien ; indisponible si coût absent ou nul. Ne pas le présenter comme rendement net fiscal. |
| FR-23 | Recherche, pagination et filtres des principales listes ; archivage confirmé, suppression interdite si historique financier ou contractuel lié. |
| FR-24 | Travaux/interventions et tâches simples : bien/bail, titre, description, statut, date cible et coût éventuellement lié à une dépense. |
| FR-25 | Révision manuelle de loyer effective à un mois futur, avec historique ; aucune modification rétroactive des échéances/document déjà émis. |
| FR-26 | CSV séparant les devises et conservant les décimales ; neutraliser les cellules pouvant être interprétées comme formules. |
| FR-27 | Interface française responsive, formulaires libellés, erreurs compréhensibles, navigation clavier et états vides sans données fictives. |
| FR-28 | Accès privé aux données et aux documents, sessions protégées, contrôle CSRF sur chaque mutation ; historique des opérations financières et finalisations. |

## Entités métier

Compte investisseur et profil bailleur ; bien ; locataire ; contact/garant ; bail
et parties ; version de loyer ; échéance ; paiement et annulation ; mouvement de dépôt ;
quittance/reçu ; dépense et affectation récupérable ; régularisation ; compteur et relevé ;
état des lieux, pièces et observations ; document ; intervention/tâche ; événement d'audit.

## Cas limites

- Février, années bissextiles, entrée/sortie en cours de mois, fin de bail ouverte.
- Saisie française avec virgule ; montants négatifs, devise incompatible, trop de décimales.
- Double clic et génération concurrente des échéances ou quittances.
- Paiement annulé après émission : document marqué annulé avec historique, jamais effacé.
- Relevé antérieur/intermédiaire incohérent, compteur remplacé, tarif inconnu.
- Fichier trop gros, MIME non autorisé, nom de fichier malveillant, téléchargement anonyme.
- Devise d'un bien figée dès utilisation financière ; erreur explicite plutôt que conversion.
- Modification d'un dossier après émission d'un document ; archivage d'un bien encore loué.

## Hypothèses et limites de la première version

- Un investisseur privé, sans portail locataire ni inscription publique.
- Une adresse principale par maison/appartement ; plusieurs biens peuvent partager une adresse.
- Chaque bien est loué intégralement ; pas de lots/chambres loués séparément dans cette version.
- Interface française ; caractères polonais pris en charge ; pas de traduction intégrale polonaise.
- EUR et PLN autorisés indépendamment du pays ; aucune conversion ou consolidation implicite.
- Les contrats signés sont importables ; les fiches et exports sont des documents de gestion,
  pas des contrats juridiquement certifiés ni une signature électronique qualifiée.
- Pas de synchronisation bancaire, paiement en ligne, envoi email automatique, télémétrie
  de compteurs, calcul fiscal national ou indexation réglementaire automatique.
- Les consommations et tarifs constituent un suivi de gestion, pas une facture fournisseur.
- Les secrets de la base seront configurés localement ; aucun accès MySQL n'est encore validé.

## Critères de succès

| ID | Résultat mesurable |
| --- | --- |
| SC-01 | Le parcours bien → locataire → bail → échéance → paiement → quittance est réalisable sans modifier la base manuellement. |
| SC-02 | Les scénarios chiffrés de paiement et consommation produisent les résultats exacts ci-dessus ; aucun total ne mélange EUR/PLN. |
| SC-03 | Répéter deux fois la génération d'un même mois ne crée aucune échéance ni quittance supplémentaire. |
| SC-04 | Un utilisateur non connecté ne peut lire aucun dossier ni fichier privé. |
| SC-05 | Les parcours principaux sont utilisables au clavier et à 360 px de largeur sans perte d'actions. |
| SC-06 | Un jeu synthétique de 100 biens et 1 000 échéances permet de consulter une liste filtrée en moins de 2 secondes sur le WSL de recette, hors démarrage. |
| SC-07 | Les dossiers et documents persistent après redémarrage et relecture depuis MySQL. |

## Inspirations fonctionnelles

Consultées le 2026-12-02 :

- [Rentila](https://www.rentila.com/) : biens, locataires, locations, quittances,
  états des lieux, régularisations, dépenses, documents et interventions.
- [BailFacile](https://www.bailfacile.fr/) : parcours propriétaire, rappels,
  documents et suivi des flux financiers.

Ces références servent uniquement à identifier les usages courants.
Aucun code, texte de modèle juridique ni design propriétaire ne sera copié.
