# Pilota — Charte et design tokens

## 1. Statut et périmètre

Document de cadrage uniquement : aucun code applicatif, composant implémenté ou dépendance.
Identité Pilota dédiée, moderne et francophone, sans identité Orange ni bibliothèque Boosted.
Cible : Symfony 8.2, templates Twig, CSS local sans CDN ; compatibilité technique à vérifier lors de l'implémentation.
Les noms de variables ci-dessous constituent un contrat futur, pas une feuille de style.

**Hypothèses de cadrage :** investisseur privé, interface française, thème clair initial,
biens en France et en Pologne, montants présentés séparément en EUR et PLN.
Pas de conversion ni de total multidevise implicites. Les exigences réglementaires nationales
et les modèles de documents restent à valider indépendamment du design.

## 2. Identité

- **Promesse :** « Votre patrimoine locatif, sous contrôle. »
- **Personnalité :** précise, sereine, contemporaine ; données lisibles avant décoration.
- **Signature :** nom Pilota en texte, bleu nuit et accents sarcelle ; aucun logo tiers.
- **Ton :** français direct, vouvoiement, actions explicites (« Ajouter un bien », « Enregistrer un paiement »).
- **Iconographie :** pictogrammes sobres, ressources locales ; toujours un libellé pour les actions importantes.
- **Densité :** intermédiaire ; tableaux lisibles, espace généreux autour des décisions.

## 3. Couleurs

| Token CSS prévu | Valeur | Usage autorisé |
| --- | --- | --- |
| `--pilota-color-canvas` | `#F5F7FB` | Fond de page |
| `--pilota-color-surface` | `#FFFFFF` | Cartes, champs, panneaux |
| `--pilota-color-ink` | `#172033` | Texte principal |
| `--pilota-color-muted` | `#526176` | Texte secondaire sur fond clair |
| `--pilota-color-primary` | `#17324D` | Navigation, bouton principal avec texte blanc |
| `--pilota-color-primary-hover` | `#102438` | Survol du bouton principal |
| `--pilota-color-accent` | `#0F766E` | Liens et accents fonctionnels sur fond blanc |
| `--pilota-color-accent-soft` | `#E6F4F1` | Surface d'accent, texte accent |
| `--pilota-color-border` | `#64748B` | Limites des champs et contrôles |
| `--pilota-color-divider` | `#DCE3ED` | Séparateurs décoratifs seulement |
| `--pilota-color-success` | `#166534` | Texte/icône de réussite |
| `--pilota-color-success-soft` | `#ECFDF3` | Fond de réussite |
| `--pilota-color-warning` | `#854D0E` | Texte/icône d'avertissement |
| `--pilota-color-warning-soft` | `#FEF9C3` | Fond d'avertissement |
| `--pilota-color-danger` | `#B91C1C` | Texte/icône d'erreur, action destructive |
| `--pilota-color-danger-soft` | `#FEF2F2` | Fond d'erreur |
| `--pilota-color-focus` | `#1D4ED8` | Anneau de focus sur surface claire |

Associations de référence : texte principal/secondaire sur blanc ou canvas ; blanc sur primary ;
accent sur blanc ou accent-soft ; chaque texte d'état sur son fond soft correspondant.
Ne pas utiliser divider comme seule limite d'un contrôle. Sur navigation sombre, le focus sera
blanc avec dégagement visible. Toute autre association doit être mesurée avant utilisation.

## 4. Typographie et données

Police système locale, sans téléchargement : `system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`.

| Token CSS prévu | Valeur | Usage |
| --- | --- | --- |
| `--pilota-font-sans` | Pile système ci-dessus | Toute l'interface |
| `--pilota-text-sm` | `0.875rem` | Métadonnées, aides |
| `--pilota-text-base` | `1rem` | Texte et contrôles |
| `--pilota-text-lg` | `1.25rem` | Titres de section |
| `--pilota-text-xl` | `1.5rem` | Indicateurs, sous-titres |
| `--pilota-text-2xl` | `2rem` | Titre de page |
| `--pilota-line-body` | `1.5` | Texte courant |
| `--pilota-line-heading` | `1.25` | Titres |
| `--pilota-weight-regular` | `400` | Texte courant |
| `--pilota-weight-medium` | `500` | Navigation, libellés |
| `--pilota-weight-strong` | `700` | Titres, chiffres clés |

- Chiffres financiers tabulaires, alignés à droite ; ne jamais tronquer un montant.
- Locale de présentation `fr-FR` : `1 250,00 EUR`, `5 400,00 PLN`, date `02/12/2026`.
- Devise explicite dans les indicateurs, colonnes et détails ; aucune somme EUR + PLN.
- Codes postaux conservés comme texte ; adresses compatibles avec les deux pays et leurs caractères.
- Relevés : unité visible à côté de la valeur (`m³`, `kWh`) ; aucun cumul entre unités différentes.

## 5. Layout, espacement et mouvement

| Tokens CSS prévus | Valeurs respectives |
| --- | --- |
| `--pilota-space-1`, `--pilota-space-2`, `--pilota-space-3`, `--pilota-space-4` | `0.25rem`, `0.5rem`, `0.75rem`, `1rem` |
| `--pilota-space-6`, `--pilota-space-8`, `--pilota-space-12` | `1.5rem`, `2rem`, `3rem` |
| `--pilota-radius-sm`, `--pilota-radius-md`, `--pilota-radius-lg` | `0.375rem`, `0.75rem`, `1rem` |
| `--pilota-content-max` | `90rem` |
| `--pilota-sidebar-width` | `16rem` |
| `--pilota-control-min-height` | `2.75rem` |
| `--pilota-focus-width`, `--pilota-focus-offset` | `0.1875rem`, `0.1875rem` |
| `--pilota-shadow-card` | `0 2px 12px rgb(23 32 51 / 6%)` |
| `--pilota-duration-fast` | `120ms` |

Seuils documentaires mobile-first : mobile < `48rem`, tablette de `48rem` à < `75rem`,
bureau ≥ `75rem`. Ce sont des seuils de contenu, pas des catégories de matériel.

- Mobile : une colonne, navigation repliée, actions principales visibles, marges `1rem`.
- Tablette : deux colonnes si les contenus le permettent, navigation repliée, marges `1.5rem`.
- Bureau : navigation latérale, contenu centré, indicateurs sur deux à quatre colonnes.
- Formulaires : une colonne par défaut, deux pour les champs courts sur écran suffisamment large.
- Listes : cartes compactes sur petit écran ou tableau défilant dans une région identifiée si les comparaisons l'exigent.
- Pas de hauteur fixe de page ni de masquage des informations essentielles aux petits écrans.
- Mouvement discret, jamais nécessaire à la compréhension ; respecter la préférence de mouvement réduit.

## 6. Couverture WCAG — cible 2.2 AA

Référence : [WCAG 2.2 Quick Reference](https://www.w3.org/WAI/WCAG22/quickref/).
Ce cadrage ne constitue ni un audit, ni une certification de conformité.

| Principe | Décisions concrètes | Critères clés |
| --- | --- | --- |
| Perceptible | Contraste texte ≥ 4,5:1 (grand texte ≥ 3:1), contrôles ≥ 3:1 ; états avec texte ; alternatives des images ; reflow à 320 px CSS | 1.1.1, 1.3.1, 1.4.1, 1.4.3, 1.4.10, 1.4.11 |
| Utilisable | Clavier intégral, lien d'évitement, focus visible non masqué ; cibles prévues de 44 × 44 px pour actions tactiles | 2.1.1, 2.1.2, 2.4.1, 2.4.3, 2.4.7, 2.4.11, 2.5.8 |
| Compréhensible | Langue française, libellés persistants, formats explicites, erreurs actionnables ; confirmation des suppressions | 3.1.1, 3.2.2, 3.3.1, 3.3.2, 3.3.3, 3.3.4 |
| Robuste | Sémantique native Twig/HTML future, ARIA minimal, annonces des mises à jour sans déplacer inutilement le focus | 4.1.2, 4.1.3 |

**Mini-checklist future :** mesurer les contrastes réels ; parcourir au clavier ; tester zoom
200 % et reflow 400 % ; contrôler les annonces avec lecteur d'écran ; vérifier erreurs, états
et focus de navigation sur mobile. Aucun test d'interface n'est possible avant implémentation.
