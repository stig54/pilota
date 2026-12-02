# Pilota — Inventaire UI

## 1. Contrat de cadrage

Inventaire prévisionnel pour Symfony 8.2 / Twig et CSS local sans CDN.
Aucun code applicatif ni composant implémenté. Identité Pilota propre, sans Orange/Boosted.
La charte de référence est [design-tokens.md](design-tokens.md).

Toutes les classes ci-dessous sont les noms exacts prévus : préfixe `pilota-`,
éléments `__element`, variantes `--variant`. Une variante s'ajoute à sa classe de base.
Les classes décrivent la présentation, jamais à elles seules un rôle accessible ou une règle métier.
Les composants partagés seront centralisés dans des fragments Twig lors de l'implémentation ;
aucun fichier de template ou de CSS n'est créé ici.

## 2. Navigation et cadre commun

| Élément | Classes CSS exactes prévues | Usage et comportement |
| --- | --- | --- |
| Application | `pilota-app`, `pilota-app__main` | Un contenu principal ; langue française |
| Lien d'évitement | `pilota-skip-link` | Premier accès clavier, visible au focus, cible le contenu principal |
| En-tête | `pilota-header`, `pilota-header__brand`, `pilota-header__actions` | Identité textuelle Pilota ; nom du compte, accès paramètres |
| Navigation latérale | `pilota-sidebar`, `pilota-nav`, `pilota-nav__list`, `pilota-nav__link`, `pilota-nav__link--current` | Navigation native ; page courante annoncée, état non fondé sur la couleur seule |
| Navigation mobile | `pilota-nav-toggle`, `pilota-nav-panel`, `pilota-nav-panel--open` | Bouton avec état développé ; panneau non modal sous l'en-tête, éléments fermés hors parcours clavier |
| Fil d'Ariane | `pilota-breadcrumb`, `pilota-breadcrumb__list`, `pilota-breadcrumb__item` | Sur les fiches et sous-pages ; page courante non cliquable |
| Titre de page | `pilota-page-header`, `pilota-page-header__title`, `pilota-page-header__description`, `pilota-page-header__actions` | Un titre principal, description courte et action principale |
| Navigation de fiche | `pilota-section-nav`, `pilota-section-nav__link`, `pilota-section-nav__link--current` | Liens vers sous-pages ; pas de faux onglets ARIA |
| Pied de page | `pilota-footer`, `pilota-footer__links` | Liens vers confidentialité, accessibilité et informations légales quand leurs contenus existent |

Un seul en-tête et un seul pied de page partagés ; points d'extension : navigation dynamique,
compte utilisateur, liens légaux. Pas de mega-menu nécessaire pour le périmètre initial.
Sur mobile, Échap ferme le panneau ouvert et rend le focus au bouton ; aucune capture du focus
puisque ce panneau n'est pas une modale.

### Arborescence principale

1. **Tableau de bord** — synthèse, échéances proches, impayés, tâches.
2. **Biens** — biens France/Pologne, adresses multiples, fiche d'un bien.
3. **Locataires** — coordonnées, baux associés, documents.
4. **Baux** — parties, bien, dates, devise, conditions, statut.
5. **Échéances et paiements** — sommes dues, encaissements, rapprochement.
6. **Quittances** — éligibilité, génération prévue, historique et téléchargement.
7. **Charges et compteurs** — charges, compteurs, relevés et justificatifs.
8. **États des lieux** — entrée/sortie, pièces, observations, photos et documents.
9. **Documents** — classement, rattachement aux entités, consultation/téléchargement.

**Paramètres** depuis l'en-tête : préférences de présentation et compte.
Les routes et modalités d'authentification ne sont pas définies par cet inventaire.

## 3. Composants communs

| Composant | Classes CSS exactes prévues | Contrat |
| --- | --- | --- |
| Conteneur/grille | `pilota-container`, `pilota-grid`, `pilota-grid--two`, `pilota-grid--metrics`, `pilota-stack` | Reflow mobile-first, aucune largeur fixe bloquante |
| Carte | `pilota-card`, `pilota-card__header`, `pilota-card__body`, `pilota-card__footer` | Titre explicite ; pas de carte entière cliquable contenant d'autres actions |
| Boutons | `pilota-button`, `pilota-button--primary`, `pilota-button--secondary`, `pilota-button--danger`, `pilota-button--icon` | Bouton pour action, lien pour navigation ; nom accessible des actions iconiques |
| Liens | `pilota-link`, `pilota-link--muted` | Visibles autrement que par leur couleur, focus distinct |
| Groupe d'actions | `pilota-actions`, `pilota-actions--wrap` | Retour à la ligne, action principale identifiable |
| Statut | `pilota-status`, `pilota-status--neutral`, `pilota-status--success`, `pilota-status--warning`, `pilota-status--danger` | Texte obligatoire : « Payé », « Partiellement payé », « En retard », etc. |
| Alerte | `pilota-alert`, `pilota-alert--info`, `pilota-alert--success`, `pilota-alert--warning`, `pilota-alert--danger`, `pilota-alert__title` | Message persistant si important ; annonce adaptée sans répétition |
| Liste de détails | `pilota-detail-list`, `pilota-detail-list__term`, `pilota-detail-list__value` | Paires libellé/valeur sémantiques |
| Tableau | `pilota-table-region`, `pilota-table`, `pilota-table__caption`, `pilota-table__number`, `pilota-table__actions` | En-têtes associés ; région de défilement nommée et accessible au clavier si nécessaire |
| Liste compacte | `pilota-record-list`, `pilota-record`, `pilota-record__title`, `pilota-record__meta`, `pilota-record__actions` | Alternative mobile sans perdre d'information/action ni dupliquer les annonces |
| Filtres | `pilota-filter-bar`, `pilota-filter-bar__fields`, `pilota-filter-bar__actions`, `pilota-filter-summary` | Recherche, pays, devise, statut, période selon écran ; réinitialisation visible |
| Pagination | `pilota-pagination`, `pilota-pagination__link`, `pilota-pagination__link--current`, `pilota-result-count` | Navigation nommée, page courante annoncée, nombre de résultats |
| Confirmation | `pilota-dialog`, `pilota-dialog__title`, `pilota-dialog__body`, `pilota-dialog__actions` | Future boîte native ; focus contenu/restauré, Échap, annulation ; suppression explicitement nommée |
| Texte masqué visuellement | `pilota-visually-hidden` | Noms contextuels, sans masquer aux technologies d'assistance |

## 4. Composants métier et écrans

| Écran | Classes CSS exactes prévues | Contenu et actions |
| --- | --- | --- |
| Tableau de bord | `pilota-dashboard`, `pilota-currency-group`, `pilota-currency-group__title`, `pilota-metric`, `pilota-metric__label`, `pilota-metric__value`, `pilota-metric__period`, `pilota-task-list` | Deux groupes EUR/PLN : dû, encaissé, impayé, charges sur une période explicite ; nombre de biens et occupation avec définition du calcul |
| Biens | `pilota-property-list`, `pilota-property-card`, `pilota-property-card__location`, `pilota-property-detail` | Pays, nom, adresses, occupation ; ajouter, consulter, modifier, archiver |
| Adresses multiples | `pilota-address-list`, `pilota-address-card`, `pilota-address-card__label`, `pilota-address-actions` | Plusieurs adresses par bien, libellé et adresse principale distincts ; adresse postale différente de l'identité du bien |
| Locataires | `pilota-tenant-list`, `pilota-tenant-detail`, `pilota-contact-list` | Identité, coordonnées, baux liés ; accès aux données personnelles limité au besoin |
| Baux | `pilota-lease-list`, `pilota-lease-detail`, `pilota-lease-summary` | Bien/adresse concernée, parties, dates, devise et montants ; statut textuel |
| Échéances | `pilota-due-list`, `pilota-due-detail`, `pilota-balance-summary` | Période, date limite, dû, payé, solde et devise ; distinction retard/partiel |
| Paiements | `pilota-payment-list`, `pilota-payment-detail`, `pilota-payment-allocation` | Date, montant, devise, moyen, référence ; affectation aux échéances et reliquat explicites |
| Quittances | `pilota-receipt-list`, `pilota-receipt-detail`, `pilota-receipt-eligibility` | Période, bail, montant/devise, état ; expliquer toute impossibilité de génération |
| Charges | `pilota-charge-list`, `pilota-charge-detail`, `pilota-charge-summary` | Bien, catégorie, période, montant/devise, justificatif ; récupération locative selon règles validées |
| Compteurs/relevés | `pilota-meter-list`, `pilota-meter-card`, `pilota-reading-list`, `pilota-reading-delta` | Identifiant, bien/adresse, type, unité, date, index et différence ; remplacement/remise à zéro identifiables |
| États des lieux | `pilota-inspection-list`, `pilota-inspection-detail`, `pilota-room-list`, `pilota-room-card`, `pilota-condition-note`, `pilota-photo-list` | Entrée/sortie, bail, date, pièces, état, observations, photos ; qualification juridique/signature à valider |
| Documents | `pilota-document-list`, `pilota-document-card`, `pilota-document-meta`, `pilota-document-actions` | Nom, type, taille, date, entité liée ; ouvrir/télécharger avec format et taille annoncés |

**Garde-fous métier visibles :** pas d'agrégat financier multidevise ; paiement et échéance
de même devise sauf processus de conversion explicitement spécifié ultérieurement ; ne pas
confondre quittance et reçu de paiement partiel. Conditions de quittancement, charges
récupérables et états des lieux à valider pour chaque pays avant implémentation.
Les indicateurs ne doivent jamais traiter une donnée manquante comme un zéro.

## 5. Inventaire des formulaires — sans implémentation

Disposition prévue : sections de page, champs empilés, grille optionnelle pour champs courts.
Réserver la modale aux confirmations, pas aux formulaires métier longs.
Le nombre final de champs, leurs obligations, libellés, aides, placeholders, validations
et dépendances seront validés avec l'utilisateur avant toute création de formulaire.

| Élément | Classes CSS exactes prévues | Exigences |
| --- | --- | --- |
| Structure | `pilota-form`, `pilota-form__section`, `pilota-form__legend`, `pilota-form__actions` | Groupes sémantiques ; enregistrer/annuler ; conserver les valeurs en erreur |
| Champ | `pilota-field`, `pilota-field--invalid`, `pilota-field__label`, `pilota-field__required`, `pilota-field__optional`, `pilota-field__help`, `pilota-field__error` | Libellé associé ; obligation explicite ; aide/erreur associées au contrôle |
| Contrôles | `pilota-input`, `pilota-select`, `pilota-textarea`, `pilota-checkbox`, `pilota-radio` | Contrôles natifs ; placeholder jamais seul libellé |
| Montant/devise | `pilota-money-field`, `pilota-money-field__currency` | Devise visible, précision documentée, formats français et validation serveur |
| Date | `pilota-date-field` | Contrôle natif ; format expliqué si saisie textuelle ; règles chronologiques selon métier |
| Téléversement | `pilota-upload`, `pilota-upload__help`, `pilota-upload__list` | Sélecteur natif ; pas de glisser-déposer obligatoire ; types/tailles à définir |
| Répétition | `pilota-repeat-group`, `pilota-repeat-group__item`, `pilota-repeat-group__actions` | Adresses, parties ou pièces ; boutons ajouter/retirer nommés, focus maintenu |
| Résumé d'erreurs | `pilota-error-summary`, `pilota-error-summary__list` | En tête après échec ; liens vers champs ; focus sur résumé |

**Groupes de saisie à cadrer :**

- Bien/adresses : nom, pays, adresses structurées et libellés, désignation principale.
- Locataire : identité, coordonnées ; ne collecter que les informations nécessaires.
- Bail : bien/adresse, locataires, dates, devise, loyer, charges et dépôt.
- Échéance/paiement : bail, période/date, montant, devise, référence et affectation.
- Charge/relevé : bien, catégorie ou compteur, date/période, montant ou index, unité, justificatif.
- État des lieux : bail, entrée/sortie, date, pièces, observations et pièces jointes.
- Document : fichier, nom, catégorie, entité liée.

**Validations à confirmer :** codes postaux selon pays, dates de bail cohérentes, précision
monétaire, traitement d'index décroissants, montants nuls/négatifs selon opération, restrictions
de fichier. Une modification de pays/devise ne doit jamais effacer silencieusement des données.
La validation côté serveur restera la référence ; erreurs textuelles françaises, sans jargon.

## 6. États vides, erreurs et chargement

| Situation | Classes CSS exactes prévues | Texte/action attendus |
| --- | --- | --- |
| Aucun enregistrement | `pilota-empty-state`, `pilota-empty-state__title`, `pilota-empty-state__description`, `pilota-empty-state__actions` | « Aucun bien pour le moment » / « Ajouter un bien » ; message adapté au module |
| Aucun résultat filtré | `pilota-empty-state`, `pilota-empty-state--filtered` | « Aucun résultat pour ces filtres » / « Réinitialiser les filtres » ; ne pas suggérer une absence totale de données |
| Données indisponibles | `pilota-unavailable`, `pilota-unavailable__reason` | « Donnée indisponible » ; raison/action quand connue, jamais « 0 EUR » par défaut |
| Erreur de page | `pilota-error-state`, `pilota-error-state__title`, `pilota-error-state__actions` | Message utile, réessayer/retour ; aucun détail technique ni donnée personnelle |
| Accès interdit/introuvable | `pilota-error-state`, `pilota-error-state--forbidden`, `pilota-error-state--not-found` | Explication sobre, retour à une page autorisée ; aucune fuite sur une ressource inaccessible |
| Chargement | `pilota-loading`, `pilota-loading__label`, `pilota-skeleton` | « Chargement en cours » annoncé sobrement ; placeholders décoratifs masqués au lecteur d'écran |
| Enregistrement | `pilota-save-status`, `pilota-save-status--pending`, `pilota-save-status--success`, `pilota-save-status--error` | Empêcher double envoi, conserver saisie, annoncer résultat sans déplacer le focus |
| Conflit de modification | `pilota-alert`, `pilota-alert--warning` | Expliquer le conflit, proposer rechargement/consultation, ne pas écraser silencieusement |

Les informations critiques persistent jusqu'à résolution. Pas de notification fugitive comme
seul retour d'erreur ; ne pas annoncer chaque animation ou chaque ligne chargée.

## 7. Couverture WCAG et corrections concrètes

Référence : [WCAG 2.2 Quick Reference](https://www.w3.org/WAI/WCAG22/quickref/), cible AA.

| Principe | Corrections à appliquer lors de l'implémentation |
| --- | --- |
| Perceptible | Titres/landmarks natifs ; statuts textuels ; contrastes de la charte mesurés ; alternatives pertinentes des photos ; tableaux avec légende et en-têtes ; devise/unité lisibles (1.1.1, 1.3.1, 1.4.1, 1.4.3, 1.4.10, 1.4.11) |
| Utilisable | Liens/boutons natifs, clavier intégral, ordre logique, focus non masqué ; retour du focus après fermeture ; pas d'action réservée au survol ou au glisser-déposer (2.1.1, 2.1.2, 2.4.3, 2.4.7, 2.4.11, 2.5.7, 2.5.8) |
| Compréhensible | Langue française ; labels et consignes ; erreurs liées aux champs ; confirmation/relecture des opérations financières et suppressions ; changements de contexte explicites (3.1.1, 3.2.2, 3.3.1–3.3.4) |
| Robuste | ARIA uniquement nécessaire ; noms/états des contrôles corrects ; annonces des résultats ; fichiers téléchargeables eux-mêmes accessibles lorsque générés (4.1.2, 4.1.3) |

### Mini-checklist de recette future

- [ ] Tous les parcours disponibles au clavier ; focus visible, non piégé, non masqué.
- [ ] Navigation mobile : fermeture, ordre de lecture et état développé corrects.
- [ ] Zoom 200 %, reflow 400 % / 320 px CSS ; seuls tableaux nécessaires défilent horizontalement.
- [ ] Contrastes mesurés sur états normal, focus, erreur, sélection et survol.
- [ ] Lecteur d'écran : titres, navigation, tableaux, champs, erreurs, annonces et modales.
- [ ] EUR/PLN séparés dans indicateurs, listes, exports et documents ; unités des relevés explicites.
- [ ] États vide, filtré, chargement, erreur et conflit testés sans perte de saisie.
- [ ] Quittances et autres documents générés vérifiés séparément pour accessibilité et validité nationale.

**Limites :** aucun score ni conformité revendiqués sans DOM, styles, comportements et
documents finaux. Aucun build ou test applicatif à lancer à ce stade documentaire.
