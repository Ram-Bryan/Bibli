# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-07 |
| 2 | Environnement installé | Terminé | 2026-12-07 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche | Terminé | 2026-12-08 |
| 5 | Modèle de données et base SQLite | En cours | — |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-07 |
| 7 | Authentification et rôles | Terminé | 2026-12-07 |
| 8 | Maquettes et retours visuels | En cours | — |
| 9 | Jalon de fin de séance | En cours | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Ianjara (ETU 4011) a organisé le dépôt et l’environnement; Bryan (ETU 4175) a participé au squelette, aux maquettes et à la suite du développement.

**Difficultés rencontrées :** Les tâches ont été développées sur des branches différentes puis intégrées. Les commits du 7 décembre montrent les premières fusions.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8)
- [x] Composer installé (version : 2.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Installation PHP/Composer et connexion SQLite vérifiées au démarrage. Les versions relevées dans le suivi initial sont PHP 8 et Composer 2.5.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : squelette MVC Flight, avec une structure minimale
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie la requête à public/index.php, qui démarre Flight.
Flight cherche l’URL dans app/routes.php et exécute la fonction correspondante.
La fonction renvoie « Hello Flight » au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis dans `docs/todo.md` et repris ci-dessous
- [x] Réponses aux pistes de recherche rédigées dans une note avec sources (`docs/recherche.md`)

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Inscription, connexion, mot de passe oublié | ✓ | | | |
| Modifier son profil et son mot de passe | | ✓ | ✓ | ✓ |
| Consulter le catalogue des livres | ✓ | ✓ | ✓ | ✓ |
| Gérer les clients et les emprunts | | ✓ | ✓ | ✓ |
| Créer et modifier les livres | | | ✓ | ✓ |
| Supprimer et restaurer livres et clients | | | ✓ | ✓ |
| Tableau de bord | | Simple | Complet | Complet |
| Gérer les comptes et les rôles | | | | ✓ |

**Pistes de recherche traitées :**

| Piste | Résumé de la réponse | Sources consultées |
|---|---|---|
| Mot de passe | La note décrit le hachage, la règle actuelle de 6 caractères et l’écart avec les recommandations NIST. | PHP, OWASP, NIST — voir [`docs/recherche.md`](recherche.md#mot-de-passe) |
| Session et jeton | Elle explique le renouvellement de session et le jeton à usage unique, haché, expirant après une heure. | OWASP — voir [`docs/recherche.md`](recherche.md#session-et-jeton-de-réinitialisation) |
| Authentification et autorisation | Elle distingue la vérification d’identité du contrôle des droits à chaque requête et signale l’inscription publique comme point à revoir. | OWASP — voir [`docs/recherche.md`](recherche.md#authentification-et-autorisation) |
| Routes et MVC | Elle présente le rôle des routes Flight, contrôleurs, modèles et vues, ainsi que la protection CSRF des POST. | Flight, OWASP — voir [`docs/recherche.md`](recherche.md#routes-et-organisation-mvc) |
| Pagination | Elle justifie la pagination serveur et les 20 lignes par page pour les listes du projet. | SQLite — voir [`docs/recherche.md`](recherche.md#pagination--serveur-plutôt-que-navigateur) |
| Requêtes N+1 | Elle recommande les jointures et requêtes groupées, et note les écrans restant à vérifier. | Microsoft Learn — voir [`docs/recherche.md`](recherche.md#requêtes-n1) |
| Validation et double envoi | Elle distingue validation serveur, CSRF et prévention des actions répétées par transactions et contraintes. | OWASP, SQLite — voir [`docs/recherche.md`](recherche.md#validation-des-données) et [`docs/recherche.md`](recherche.md#double-envoi-et-csrf) |
| Suppression logique ou définitive | Elle décrit la corbeille restaurable, la purge contrôlée et la conservation de l’historique des emprunts. | Laravel — voir [`docs/recherche.md`](recherche.md#suppression-logique-et-définitive) |
| Indicateurs et graphique | Elle préconise des chiffres cohérents avec les listes et justifie un graphique en barres pour les emprunts par jour. | Chart.js — voir [`docs/recherche.md`](recherche.md#indicateurs-et-graphique) |
| Vérification du profil | Elle justifie de redemander le mot de passe actuel pour modifier l’e-mail ou le mot de passe. | OWASP — voir [`docs/recherche.md`](recherche.md#vérification-supplémentaire-du-profil) |
| États, accessibilité et erreurs | Elle couvre messages d’état, contraste, taille des cibles, focus visible et erreurs sans détails techniques. | W3C, OWASP — voir [`docs/recherche.md`](recherche.md#états-de-l’écran-et-accessibilité) et [`docs/recherche.md`](recherche.md#erreurs-sans-détails-techniques) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis dans `database/script.sql`
- [ ] Schéma du modèle dessiné dans un fichier dédié (à faire)
- [x] Schéma SQL écrit dans `database/script.sql` (le nom diffère de `schema.sql`)
- [x] Données de démonstration incluses dans le même script (pas de fichier `seed.sql` séparé)
- [x] Base SQLite créée dans `data/biblio.db`
- [x] Connexion PDO via `Flight::db()` configurée dans `app/bootstrap.php`

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le schéma contient les rôles, utilisateurs, clients, auteurs, catégories, livres, emprunts et lignes d’emprunt, paramètres, tentatives de connexion et jetons. Les clés étrangères relient les livres à leurs auteurs/catégories et les lignes d’emprunt aux livres. Les utilisateurs, clients et livres utilisent `supprime_le` pour la suppression logique. La vue `v_livre_statut` calcule la disponibilité et les retards.

**Difficultés rencontrées :** Des erreurs « no such column » et des écarts sur `v_livre_statut` venaient d’une base locale plus ancienne que le code. Le script `database/script.sql` a été aligné pour les nouvelles installations; des fichiers de migration restent présents pour les bases déjà créées. Pour repartir proprement, créer la base à partir du script SQL à jour.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-07 | ETU 2 |
| Pagination | [x] | 2026-12-07 | ETU 2 |
| Détail | [x] | 2026-12-07 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-07 | ETU 2 |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-07 | ETU 2 |
| Modification | [x] | 2026-12-07 | ETU 2 |
| Suppression avec confirmation | [x] | 2026-12-07 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le modèle `Client` porte les requêtes PDO; le contrôleur vérifie le rôle et valide les champs avant d’appeler le modèle. La liste utilise recherche, tri et pagination côté serveur. Les messages passent par `Flash`; la suppression est logique et une confirmation est demandée.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-07 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 2026-12-07 | ETU 1 |
| Déconnexion | [x] | 2026-12-07 | ETU 1 |
| Protection des pages selon le rôle | [x] | 2026-12-07 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 2026-12-07 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Aucun résultat de test de sécurité n’est consigné dans les commits consultés. Les contrôles de rôle et les réponses 403/404 sont implémentés; il reste à documenter un test manuel.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés dans `docs/maquettes/`
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Le design utilise le bordeaux `#600125`, des fonds clairs, les polices Outfit et Playfair Display, des formulaires/tableaux cohérents et des retours visuels de succès, d’erreur et de chargement. Le système est décrit dans `docs/maquettes/biblioth_que_design_system.md`. Les retours de tests utilisateurs ne sont pas consignés.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible (ce fichier est encore à ajouter)
- [ ] `README` expliquant comment installer et lancer le projet (le README actuel décrit encore un ancien squelette générique)
- [x] Base SQLite créée à partir de `database/script.sql`
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : [`c1c7f53c7d75f22d3681881a2d724542d19f35d4`](https://github.com/Ram-Bryan/Bibli/commit/c1c7f53c7d75f22d3681881a2d724542d19f35d4) — fusion de la branche `corbeille_bouton` (8 décembre 2026)**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | Non consignée | Squelette Flight, schéma SQLite, maquettes, styles, clients, emprunts/tableau de bord, authentification et rôles | Documentation, tests de sécurité et vérifications fonctionnelles à consigner | Intégration de branches et premiers écarts entre le schéma et le code |
| 2026-12-08 | Non consignée | Livres et profil, mot de passe oublié, corbeilles avec suppression définitive, raccourcis de corbeille et filtre auteur; note de recherche créée | Diagramme de données, README projet, historique des livres, tests utilisateurs/sécurité et vérifications fonctionnelles | Base locale ancienne et erreurs de colonnes; script SQL corrigé, migrations historiques encore présentes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 4011, Ianjara) | Organisation/outillage, authentification et rôles, comptes, livres et profil, mot de passe oublié et corbeille livres/comptes, intégration et correction de la vue SQL. |
| Membre 2 (ETU 4175, Bryan) | Squelette initial, maquettes et styles, gestion des clients, emprunts/tableau de bord et historique. |

---

## Bilan du binôme

**Points réussis :** Un socle MVC Flight/SQLite existe; les principaux parcours clients, livres, profils, emprunts et authentification sont présents. Le dépôt contient des maquettes, des composants de retour utilisateur et un historique de commits réparti entre les deux membres.

**Difficultés principales du projet :** Alignement des branches et des vues SQL avec les modèles. Le mot de passe oublié écrit le lien de réinitialisation dans `data/emails.log`; l’envoi d’e-mail réel reste à mettre en place.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Le navigateur appelle une route, le contrôleur vérifie les droits et les données, le modèle exécute les requêtes préparées, puis la vue rend le résultat. Un jeton CSRF protège les POST et une migration met à jour les bases déjà créées.

**Points à reprendre avec l'enseignant :** Confirmer le format attendu du diagramme de données, le scénario de démonstration et les tests de sécurité/utilisateurs.
