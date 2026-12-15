# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Ianjara1019 |
| ETU 1 (numéro étudiant du membre 1) | 4011 |
| Membre 2 (nom, prénom) | Ram-Bryan |
| ETU 2 (numéro étudiant du membre 2) | 4175 |
| Contexte choisi (gargote, papeterie, autre) | Bibliothèque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/Ram-Bryan/Bibli.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle (ETU 2)
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'un emprunt
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Les tests manuels de sécurité restent à consigner.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-11 |
| 2 | Alertes du tableau de bord | Terminé | 2026-12-11 |
| 3 | Préférences de l'utilisateur | En cours | — |
| 4 | Gestion de la perte de connexion | À faire | — |
| 5 | Contrôle qualité final | À faire | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran des corbeilles (livres, clients et comptes dont `supprime_le` est rempli) | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Restauration d'un élément | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-11 | ETU 1 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-08 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-08 | ETU 1, ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses emprunts ?) et justification :**

La restauration concerne uniquement l’élément choisi. Les éléments liés ne sont pas restaurés automatiquement. Les livres et les clients référencés dans l’historique sont conservés lors d’une suppression définitive.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La suppression définitive est manuelle afin d’éviter la perte automatique de données utiles à l’historique.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | S/O | — | — |
| Alerte d’emprunts en retard | [x] | 2026-12-08 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-08 | ETU 2 |
| Lien de l’alerte de retard vers la liste filtrée correspondante | [x] | 2026-12-11 | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-08 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque livre) : sans objet dans ce projet : chaque livre du catalogue est une unité distincte et le schéma ne stocke pas de quantité par titre.
- Critère d'un emprunt en retard : Un livre non rendu dont la date `retour_prevu_le` est antérieure à aujourd’hui.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Non applicable : le schéma ne stocke pas de quantité par livre.
```

Le tableau de bord affiche les emprunts en retard avec un lien vers `/emprunts?filtre=retard`, dans la vue utilisateur comme dans la vue complète de gestion. Le lien est visible même lorsqu’il y a cinq retards ou moins.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-11 | ETU 1 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-11 | ETU 1 |
| Activation et désactivation des notifications | [x] | 2026-12-11 | ETU 1 |
| Préférences enregistrées côté serveur | [x] | 2026-12-11 | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | — | — |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

La langue (`fr` ou `en`) est enregistrée dans `utilisateur.langue`. Les libellés principaux du menu, de la navigation et du tableau de bord sont traduits par `app/core/Traduction.php`; les autres pages restent en français pour le moment. Les notifications sont enregistrées dans `preference_utilisateur.notifications_actives`; leur envoi n’est pas encore relié à des événements de l’application.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-11 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-11 | ETU 2 |
| Bouton pour réessayer | [x] | 2026-12-11 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-11 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-11 | ETU 2 |

La détection utilise `navigator.onLine` et les événements `online` / `offline` pour afficher l'état de connexion dans l'interface. Ce signal indique l'état réseau connu du navigateur, mais ne confirme pas que le serveur répond. Les formulaires de création de clients, livres, comptes et emprunts portent une clé aléatoire; seul son hash est conservé. La clé, l'empreinte des données, la création et l'entrée du journal sont traitées dans une transaction. Un rejeu identique retourne l'enregistrement déjà créé sans répéter la création ni le journal; une même clé avec des données différentes est refusée.

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Dans les outils de développement du navigateur, sélectionner « Offline » dans l’onglet Réseau, remplir puis envoyer un formulaire de création. Vérifier le message d’échec et la conservation des champs, puis rétablir « Online » et cliquer sur « Réessayer ». Vérifier que le formulaire mène au résultat et qu’un seul enregistrement et une seule entrée de journal existent. Les formulaires sans clé d’idempotence n’offrent pas de nouvel essai automatique après un résultat incertain. Tests manuels à réaliser; aucun résultat n’est encore consigné.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Une première requête peut être enregistrée même si sa réponse n’atteint pas le navigateur.
Le rejeu avec la même clé et les mêmes données retourne le résultat précédent sans recréer l’élément.
Le serveur lie cette clé à la session et à l’empreinte des données; une réutilisation différente est refusée.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Envoi des notifications, traduction des pages restantes, gestion de perte de connexion et tests manuels de la partie 1 non terminés.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

À faire après implémentation des fonctions restantes; aucun scénario complet de partie 2 n’est consigné.

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'un emprunt et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer les livres en retard et ouvrir leur liste
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** [`92d257af5a29adde649f551ca3bfa918dfee5900`](https://github.com/Ram-Bryan/Bibli/commit/92d257af5a29adde649f551ca3bfa918dfee5900) — `feat: ajouter un résumé des outils et des modifications apportées dans le suivi d'avancement` (2026-12-11).

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Partie 2 | Codex / OpenAI | Appui ponctuel pour vérifier l’avancement du projet | Vérification des fonctions dans le code et la documentation; aucun test manuel de cette partie lancé | État existant renseigné; fonctions absentes et tests non réalisés laissés à faire |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le critère de stock bas ne correspond pas au modèle du catalogue : chaque exemplaire est un livre distinct. Le schéma et les vues du projet permettent de constater cette différence.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Un état affiché peut être calculé depuis les données enregistrées. Dans ce projet, le retard d’un livre dépend de son échéance et de son retour effectif.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | Non consignée | ETU 1 : accès aux retards depuis les deux tableaux de bord, préférences de notification et libellés principaux en français et en anglais; documentation associée | Vérification manuelle des préférences depuis un autre navigateur, envoi des notifications, traduction des pages restantes, mode hors ligne, contrôles qualité et démonstration complète | Aucun blocage technique consigné |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification, réinitialisation du mot de passe, comptes et rôles, livres, profil, paramètres, préférences et traductions principales. |
| Membre 2 (ETU 2) | Squelette Flight, interface, clients, emprunts, alertes initiales du tableau de bord, journalisation et vérification d’e-mail. |

---

## Bilan final du projet

**Points réussis :** Le projet gère le catalogue, les clients, les comptes, les emprunts, les corbeilles, le journal et les paramètres. Une note de recherche avec des sources est présente.

**Difficultés principales du projet :** La vérification d’e-mail, les traductions effectives, les notifications, la gestion hors ligne et plusieurs tests manuels restent à faire.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route reçoit une requête, le contrôleur valide les données et appelle les modèles, puis la vue affiche la réponse. Les changements de données sont protégés côté serveur.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Le binôme précise les besoins, examine les propositions, choisit les règles fonctionnelles et doit vérifier les changements avant de les valider.

**Points à reprendre avec l'enseignant :** Confirmer si la gestion des traductions, les notifications et la gestion de perte de connexion sont requises dans le contexte de la bibliothèque.
