---
name: "Bibliothèque — Système de Design"
description: "Système de design éditorial et structuré pour le backoffice de gestion de bibliothèque (Bordeaux & Pierre, Playfair Display & Outfit)."
---

## Overview

Ce système de design habille l'application web de gestion de bibliothèque (**Bibliothèque**) destinée au personnel (utilisateurs, gestionnaires, administrateurs) et aux écrans d'accès visiteurs. Il marie la rigueur d'un backoffice administratif (inspiré de l'ergonomie claire de Bootstrap 5) à une esthétique littéraire chaleureuse : un bordeaux profond évoquant la reliure classique, posé sur un papier chaud légèrement rosé, avec une hiérarchie nette entre titres éditoriaux et tableaux opérationnels.

## Colors

La palette repose sur un bordeaux soutenu (`primary`) pour les actions principales et l'ancrage de marque, accompagné d'une pierre chaude (`secondary`) pour les contrôles secondaires et d'un vert forêt (`tertiary`) pour les confirmations positives. Les statuts métier (emprunt rendu, retard, alerte) utilisent des couleurs sémantiques dédiées et contrastées.

```yaml
colors:
  success: "#14532D"
  on-success: "#FFFFFF"
  success-container: "#DCFCE7"
  on-success-container: "#14532D"
  warning: "#92400E"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#78350F"
  info: "#1E40AF"
  on-info: "#FFFFFF"
  info-container: "#DBEAFE"
  on-info-container: "#1E3A8A"
  light:
    primary: "#600125"
    on-primary: "#FFFFFF"
    primary-container: "#7F1D3A"
    on-primary-container: "#FFECEE"
    secondary: "#645D58"
    on-secondary: "#FFFFFF"
    secondary-container: "#EAE1DA"
    on-secondary-container: "#342F2B"
    tertiary: "#003619"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#004F27"
    on-tertiary-container: "#C3FFCF"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FFF8F7"
    on-background: "#23191A"
    surface: "#FFF8F7"
    surface-dim: "#E9D5D7"
    surface-bright: "#FFF8F7"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#FFF0F1"
    surface-container: "#FDE9EB"
    surface-container-high: "#F7E4E5"
    surface-container-highest: "#F1DEE0"
    on-surface: "#23191A"
    surface-variant: "#F9DBDF"
    on-surface-variant: "#564245"
    outline: "#897174"
    outline-variant: "#DCC0C3"
    inverse-surface: "#392D2F"
    inverse-on-surface: "#FFECEE"
    inverse-primary: "#FFB2BF"
  dark:
    primary: "#FFB2BF"
    on-primary: "#640527"
    primary-container: "#7F1D3A"
    on-primary-container: "#FF8FA6"
    secondary: "#CEC5BF"
    on-secondary: "#342F2B"
    secondary-container: "#4B4641"
    on-secondary-container: "#EAE1DA"
    tertiary: "#91D6A1"
    on-tertiary: "#00391A"
    tertiary-container: "#004F27"
    on-tertiary-container: "#7CC08D"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#1A1112"
    on-background: "#F1DEE0"
    surface: "#1A1112"
    surface-dim: "#1A1112"
    surface-bright: "#423638"
    surface-container-lowest: "#150C0D"
    surface-container-low: "#23191A"
    surface-container: "#271D1E"
    surface-container-high: "#322729"
    surface-container-highest: "#3E3233"
    on-surface: "#F1DEE0"
    surface-variant: "#564245"
    on-surface-variant: "#DCC0C3"
    outline: "#A38B8E"
    outline-variant: "#564245"
    inverse-surface: "#F1DEE0"
    inverse-on-surface: "#392D2F"
    inverse-primary: "#A23954"
```

## Typography

La typographie associe **Playfair Display** pour les grands titres de page et l'identité éditoriale, **Outfit** pour l'ensemble de l'interface (navigation, tableaux, formulaires, boutons), et **Source Code Pro** pour les identifiants techniques (ISBN, cotes, numéros d'emprunt). Les chiffres de tableaux et de compteurs utilisent systématiquement `tabular-nums`.

```yaml
typography:
  display-lg:
    fontFamily: "Playfair Display"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Playfair Display"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Playfair Display"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Outfit"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.1px
  title-lg:
    fontFamily: "Outfit"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Outfit"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Outfit"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Outfit"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Outfit"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Outfit"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Outfit"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Outfit"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.4px
  mono-sm:
    fontFamily: "Source Code Pro"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

L'application repose sur deux mises en page :
1. **`layout_auth`** : page centrée (`max-w-md`) sur fond `surface`, abritant une carte unique sans barre latérale pour les écrans d'accès et d'erreur.
2. **`layout_app`** : backoffice fluide avec une barre latérale fixe à gauche (`256px`), une barre supérieure (`64px`) contenant le fil d'Ariane et le menu utilisateur, puis une zone de contenu principale structurée sur une grille 12 colonnes avec un pas de `4px` / `8px`.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 24px
```

## Elevation & Depth

La hiérarchie visuelle privilégie des surfaces tonales nettes (`surface-container-lowest` pour les cartes et tableaux sur fond `surface`) associées à des bordures fines (`1px solid outline-variant`). Les ombres portées restent discrètes et sont réservées aux menus déroulants, fenêtres modales de confirmation et à la carte d'authentification.

## Shapes

Les formes sont structurées et lisibles : `6px` pour les boutons, champs de saisie et éléments de navigation, `10px` pour les cartes et tableaux, et `9999px` pour les badges de statut et avatars.

```yaml
rounded:
  sm: 4px
  DEFAULT: 6px
  md: 10px
  lg: 14px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Les transitions sont rapides et fonctionnelles : retour immédiat au survol et au focus (`100ms`), ouverture fluide des menus et modales (`200ms`). Aucune animation décorative continue n'est utilisée, et `prefers-reduced-motion` est respecté.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

Le ton est professionnel, clair et bienveillant, intégralement rédigé en français. Les titres utilisent la casse phrase (« Tableau de bord », « Nouvel emprunt »). Les boutons d'action commencent par un verbe d'action précis (« Enregistrer le client », « Ajouter un livre », « Confirmer la suppression ») plutôt que des libellés génériques. Les messages d'erreur sous les champs formulent clairement la correction attendue, et les listes vides proposent toujours une action de création directe. Les dates suivent le format français `JJ/MM/AAAA`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Modal** → `@components/modal.html` — `modal-standard`, `modal-alert`, `modal-drawer`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
