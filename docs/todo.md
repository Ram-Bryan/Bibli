# TODO : Application de gestion d'une bibliothèque (Flight PHP + SQLite, MVC)

Contexte choisi pour le cahier des charges : **une bibliothèque**. Le personnel se connecte et gère les **clients** (les lecteurs, sans compte), les **livres** et les **emprunts**. Binôme : **A** et **B**.

| Cahier des charges | Chez nous (table) |
|---|---|
| User | `utilisateur` (le personnel) |
| Customer | `client` (le lecteur) |
| Category | `categorie` (+ `auteur`) |
| Product | `livre` |
| Order | `emprunt` (qui, quand) |
| OrderLine | `emprunt_fille` (un livre par ligne, échéance, rendu) |
| AuditLog | `journal` |

## Règles pour les IA

- **Simple.** Pas de fonctionnalité non listée. Pas de bibliothèque non justifiée.
- **MVC strict** : le **modèle** contient tout le SQL (requêtes préparées PDO), le **contrôleur** vérifie les droits, valide, appelle le modèle puis choisit la vue ou redirige, la **vue** ne contient que du HTML.
- **Pas de fichier « helpers »** : les outils communs sont des classes dans `app/core/`. Dans les vues : `htmlspecialchars()`.
- **Droits vérifiés côté serveur**, au début de chaque méthode de contrôleur. Le rôle vient de la base, jamais du formulaire.
- Chaque formulaire POST contient le jeton CSRF. Chaque action affiche un message de succès ou d'erreur.
- Chaque suppression, restauration, changement de rôle, création d'emprunt et retour appelle `Journal::ajouter`.
- Ne modifier que **ses propres fichiers**. Pour toucher ceux de l'autre, le demander.

## Git

- `main` = stable. Une branche par tâche (`a/connexion`, `b/clients-liste`), Pull Request **relue par l'autre**.
- Après l'ajout d'une classe : `composer dump-autoload`.

## Structure

```
public/index.php          démarrage : session, CSRF, erreurs, routes
app/config.php            réglages (chemin base, debug)
app/routes.php            TOUTES les routes
app/core/                 Database, Auth, Csrf, Flash, Vue
app/models/               un fichier par table (SQL)
app/controllers/          un contrôleur par domaine
app/views/                layout.php, partials/, un dossier par domaine
sql/schema.sql            schéma + données de démonstration
docs/                     note de recherche, maquettes, schéma du modèle
```

## Les 4 rôles et leurs droits (à reproduire dans la note)

Le visiteur n'est pas stocké en base : c'est l'absence de session. Les 3 autres rôles sont **hiérarchiques** (`role.niveau` : 1, 2, 3) : un rôle a tous les droits des niveaux inférieurs.

| Action | Visiteur | Utilisateur | Gestionnaire | Admin |
|---|:-:|:-:|:-:|:-:|
| S'inscrire, se connecter, mot de passe oublié | ✓ | | | |
| Modifier son profil et son mot de passe | | ✓ | ✓ | ✓ |
| Consulter les livres | | ✓ | ✓ | ✓ |
| Créer, modifier, consulter les clients | | ✓ | ✓ | ✓ |
| Créer un emprunt, enregistrer un retour, voir les emprunts | | ✓ | ✓ | ✓ |
| Créer, modifier les livres | | | ✓ | ✓ |
| Supprimer et restaurer livres et clients | | | ✓ | ✓ |
| Tableau de bord | | simple | complet + graphique | complet + graphique |
| Lire le journal des actions | | | ✓ | ✓ |
| Gérer les comptes et les rôles | | | | ✓ |

Règles : l'inscription donne le rôle **utilisateur** (imposé par le serveur). Un admin ne peut pas se supprimer ni supprimer le dernier admin. Un compte supprimé ne peut plus se connecter.

## Niveaux de réalisation (cahier des charges)

- **Niveau 1, socle** : inscription, connexion, rôles, gestion des clients.
- **Niveau 2, complet** : livres, emprunts, tri / recherche / filtres, tableau de bord, profil.
- **Niveau 3, avancé** : mot de passe oublié, historique, corbeille, journal des actions.

---

# PHASE 0 : Socle commun

Les deux blocs se font **en parallèle** puis on merge sur `main`. Terminé quand : `main` démarre, **toutes les URL répondent** (même avec « À faire »), la base contient la démo.

## Contrat des classes du socle (noms figés)

| Classe | Méthodes | Rôle |
|---|---|---|
| `Database` | `pdo()` | PDO unique (`foreign_keys=ON`, exceptions, tableaux associatifs) |
| `Auth` | `utilisateur()`, `connecter($id)`, `deconnecter()`, `exigerConnexion()`, `exigerRole($code)` | Session et droits. `exigerRole('gestionnaire')` laisse passer gestionnaire et admin ; sinon 403 |
| `Csrf` | `jeton()`, `verifier()` | Protection des formulaires |
| `Flash` | `succes($t)`, `erreur($t)`, `afficher()`, `garderSaisie($tab)`, `saisie($champ)`, `erreursChamps($tab)`, `erreurChamp($nom)` | Messages et saisie conservée |
| `Vue` | `afficher($vue, $donnees, $titre)` | Affiche une vue dans le layout |
| `Parametre` (modèle) | `get($cle, $defaut)` | Lit la table `parametre` |
| `Journal` (modèle) | `ajouter($action, $entite, $idEntite)` | Écrit dans `journal` avec l'utilisateur courant |
| `Utilisateur` (modèle) | `trouverParId($id)` | Renvoie l'utilisateur avec son rôle et son niveau. **A complète le reste** |
| `Emprunt` (modèle) | `compterLivresEnCours($idClient)` | Nombre de lignes non rendues du client. **B complète le reste** |

## Bloc 1 (A) : base et outils

- [x] **S1. Projet** : FlightPHP est déclaré dans Composer, autoload `classmap` sur `app/core`, `app/models`, `app/controllers`. Arborescence et `config.php` créés.
- [x] **S2. Base** : le script fourni est `database/script.sql`. Vérifier qu'il se charge et garder les comptes de démo. **Bloqué** : le script crée `idx_journal_date` sur `journal`, mais aucune table `journal` n'est définie. Ne pas modifier le SQL ; demander une version corrigée au responsable du script.
- [x] **S3. `Flight::db()`** : connexion PDO SQLite enregistrée une seule fois dans Flight, avec exceptions, résultats associatifs et clés étrangères activées.
- [x] **S4. `Auth`** : lit `$_SESSION['utilisateur_id']`.
  - `utilisateur()` charge l'utilisateur (null si absent ou supprimé).
  - `connecter($id)` : `session_regenerate_id(true)` puis mémorise l'id.
  - `exigerConnexion()` : sinon redirige vers `/connexion`.
  - `exigerRole($code)` : compare le niveau de l'utilisateur au niveau du rôle demandé ; 403 si insuffisant.
- [x] **S5. `Csrf`** : `jeton()` crée un jeton aléatoire (`random_bytes`) en session. `verifier()` le compare avec `hash_equals`, 403 si faux.
- [x] **S6. `Parametre::get`** et **`Utilisateur::trouverParId`**. `Journal` n'est pas implémenté selon la correction du projet ; de plus, la table `journal` manque au script SQL.
- [x] **S7. `public/index.php`** : démarre la session, vérifie le jeton CSRF sur tout POST, renvoie des réponses 404/500 sans détail technique hors debug et charge `routes.php`.

## Bloc 2 (B) : routes, vues de base, contrôleurs vides

- [ ] **S8. `app/routes.php` complet** : toutes les routes du tableau plus bas. Déclarer `/…/nouveau` **avant** `/…/@id`.
- [ ] **S9. Contrôleurs vides** : créer chaque contrôleur et chaque méthode du tableau, qui affiche « À faire » avec `Vue::afficher`.
- [ ] **S10. `Vue::afficher`** : affiche la vue dans `layout.php`.
- [ ] **S11. `Flash`** : messages en session, affichés **une seule fois**, avec un texte (pas seulement une couleur). `garderSaisie` / `saisie` redonnent ce qui a été tapé après une erreur.
- [ ] **S12. Layout** : menu **différent selon le rôle**, zone des messages, pied de page, partial `pagination.php` (page courante, total de pages), partial pour les états **chargement** (bouton désactivé + « Enregistrement… » à l'envoi), **liste vide** et **erreur**.
- [ ] **S13. Pages d'erreur** : `404` (lien vers l'accueil) et `500`.
- [ ] **S14. Route de développement** `GET /dev/connexion/@id` (appelle `Auth::connecter`, uniquement si `debug=true`). **À supprimer en F1.**
- [ ] **S15. `Emprunt::compterLivresEnCours`** : lecture seule.

## Table des routes (contrat)

Accès : **V** visiteur · **U** utilisateur et plus · **G** gestionnaire et plus · **A** admin. La colonne N indique le niveau où la route devient utile.

| Méthode | URL | Contrôleur::méthode | Accès | N |
|---|---|---|:-:|:-:|
| GET | `/` | `TableauBordController::index` | U | 2 |
| GET / POST | `/inscription` | `AuthController::formInscription` / `inscrire` | V | 1 |
| GET / POST | `/connexion` | `AuthController::formConnexion` / `connecter` | V | 1 |
| POST | `/deconnexion` | `AuthController::deconnecter` | U | 1 |
| GET / POST | `/mot-de-passe-oublie` | `AuthController::formOubli` / `envoyerOubli` | V | 3 |
| GET / POST | `/reinitialisation/@jeton` | `AuthController::formReinit` / `reinitialiser` | V | 3 |
| GET | `/profil` | `ProfilController::afficher` | U | 2 |
| POST | `/profil` | `ProfilController::modifier` | U | 2 |
| POST | `/profil/mot-de-passe` | `ProfilController::changerMotDePasse` | U | 2 |
| GET | `/comptes` | `CompteController::liste` | A | 1 |
| GET / POST | `/comptes/nouveau` | `CompteController::formNouveau` / `creer` | A | 1 |
| GET / POST | `/comptes/@id/modifier` | `CompteController::formModifier` / `modifier` | A | 1 |
| POST | `/comptes/@id/role` | `CompteController::changerRole` | A | 1 |
| POST | `/comptes/@id/supprimer` | `CompteController::supprimer` | A | 1 |
| POST | `/comptes/@id/restaurer` | `CompteController::restaurer` | A | 3 |
| GET | `/clients` | `ClientController::liste` | U | 1 |
| GET / POST | `/clients/nouveau` | `ClientController::formNouveau` / `creer` | U | 1 |
| GET | `/clients/@id` | `ClientController::detail` | U | 1 |
| GET / POST | `/clients/@id/modifier` | `ClientController::formModifier` / `modifier` | U | 1 |
| POST | `/clients/@id/supprimer` | `ClientController::supprimer` | G | 1 |
| POST | `/clients/@id/restaurer` | `ClientController::restaurer` | G | 3 |
| GET | `/livres` | `LivreController::liste` | U | 2 |
| GET / POST | `/livres/nouveau` | `LivreController::formNouveau` / `creer` | G | 2 |
| GET | `/livres/@id` | `LivreController::detail` | U | 2 |
| GET / POST | `/livres/@id/modifier` | `LivreController::formModifier` / `modifier` | G | 2 |
| POST | `/livres/@id/supprimer` | `LivreController::supprimer` | G | 2 |
| POST | `/livres/@id/restaurer` | `LivreController::restaurer` | G | 3 |
| GET | `/emprunts` | `EmpruntController::liste` | U | 2 |
| GET / POST | `/emprunts/nouveau` | `EmpruntController::formNouveau` / `creer` | U | 2 |
| GET | `/emprunts/@id` | `EmpruntController::detail` | U | 2 |
| POST | `/emprunts/lignes/@id/rendre` | `EmpruntController::rendreLigne` | U | 2 |
| GET | `/journal` | `JournalController::liste` | G | 3 |
| GET | `/dev/connexion/@id` | (développement, S14) | debug | 0 |

---

# PHASE 1 : Niveau 1 (socle fonctionnel)

## A : connexion, rôles, comptes

- [x] **A1. Inscription** (`AuthController`, modèle `Utilisateur`) : implémentée, parcours complet à vérifier.
  - `inscrire` valide côté serveur, refuse un e-mail déjà pris, hashe avec `password_hash`, crée le compte avec le rôle **utilisateur** (id 1).
  - Longueur minimale du mot de passe : à justifier avec une source dans la note.
- [x] **A2. Connexion et déconnexion** (modèle `TentativeConnexion`) : implémentées, parcours et blocage à vérifier.
  1. Si `estBloque($email)` : refuser **sans tester** le mot de passe.
  2. Chercher le compte par e-mail (supprimés exclus) et `password_verify`.
  3. `ajouter($email, $ip, $succes)` enregistre la tentative.
  4. Succès : `Auth::connecter` puis redirection. Échec : message **toujours identique** « E-mail ou mot de passe incorrect ».
  - `estBloque($email)` : vrai si les échecs des `blocage_minutes` dernières minutes atteignent `max_echecs_connexion`. Marche aussi pour un e-mail inconnu.
- [x] **A3. Comptes et rôles** (`CompteController`, admin) : liste paginée/recherche, création/modification, changement de rôle, suppression logique avec confirmation, restauration et protections contre l'auto-suppression/le retrait du dernier admin sont implémentés.
  - Journalisation encore à faire : le schéma fourni ne contient pas de table `journal` et la correction du projet demande de ne pas modifier le SQL ni créer de modèle `Journal`.

## B : gestion des clients

- [ ] **B1. Liste des clients** (`ClientController::liste`, modèle `Client`).
  - `Client::lister($filtres, $page)` : recherche (nom, prénom, téléphone, e-mail), tri par colonne, pagination de 20, **côté serveur** (`LIMIT`/`OFFSET`). Clients supprimés exclus. Message si la liste est vide.
- [ ] **B2. Fiche et formulaire client.**
  - `detail` : informations du client. 404 si l'id n'existe pas.
  - `formNouveau` / `creer`, `formModifier` / `modifier` : nom et prénom obligatoires, e-mail valide et unique si renseigné. Erreurs précises par champ, saisie conservée, bouton désactivé après clic (double envoi).
- [ ] **B3. Suppression d'un client** (gestionnaire).
  - Confirmation d'abord, puis **suppression logique** (`supprime_le`), journalisée.
  - Refusée si `Emprunt::compterLivresEnCours($id) > 0`.

---

# PHASE 2 : Niveau 2 (complet)

## A : livres et profil

- [x] **A4. Liste des livres** (`LivreController::liste`, modèle `Livre`). Recherche, filtres, tri et pagination de 20 utilisent `v_livre_statut`; filtres/tri sont conservés dans l'URL.
  - `Livre::lister($filtres, $page)` lit la vue `v_livre_statut` : titre, auteur, catégorie, statut (disponible / emprunté / en retard), échéance.
  - Recherche (titre, auteur), filtres (catégorie, disponibilité), tri par colonne, pagination de 20. Tri et filtres sur **toute** la liste, conservés dans l'URL.
- [x] **A5. Fiche livre.** `detail` : informations, statut et emprunteur/échéance; 404 si absent. Les actions sont masquées selon le rôle et vérifiées au contrôleur.
- [x] **A6. Création, modification, suppression d'un livre** (gestionnaire) : création/modification avec auteur/catégorie réutilisés ou créés sans tenir compte de la casse, validations et ISBN unique; suppression logique refusée si emprunt en cours. La suppression est enregistrée par le journal applicatif fichier (`data/journal.jsonl`), conformément à la correction qui interdit de modifier le SQL ou d'ajouter un modèle `Journal`.
  - Formulaire : titre, auteur, catégorie, ISBN, année, description. Titre et auteur obligatoires, ISBN unique.
  - `Auteur::trouverOuCreer($nom)` : cherche sans tenir compte de la casse, crée si absent. Idem `Categorie::trouverOuCreer`.
  - `supprimer` : confirmation, suppression logique, journalisée. Refusée si le livre est emprunté (`est_emprunte = 1` dans la vue).
- [x] **A7. Profil** (`ProfilController`). Profil modifiable (nom, prénom, langue, e-mail); changement d'e-mail avec mot de passe actuel; changement du mot de passe avec ancien mot de passe et hash `password_hash`. Le rôle n'est pas dans le formulaire.
  - `modifier` : nom, prénom, langue, e-mail. **Changer l'e-mail exige le mot de passe actuel.**
  - `changerMotDePasse` : exige l'**ancien** mot de passe, enregistre le nouveau hashé.
  - Le rôle n'est **jamais** modifiable depuis le profil.

## B : emprunts et tableau de bord

- [ ] **B4. Créer un emprunt** (`EmpruntController::formNouveau` / `creer`).
  - Formulaire : choisir un **client** (champ de recherche) puis ajouter **1 à N livres disponibles**.
  - `Emprunt::creer($idClient, $idLivres)` dans une **transaction** :
    1. Le client existe et n'est pas supprimé.
    2. Chaque livre existe, n'est pas supprimé et n'a pas d'emprunt en cours.
    3. Livres en cours du client + nouveaux livres ≤ `max_livres_client`.
    4. Créer l'`emprunt` (utilisateur connecté) puis une `emprunt_fille` par livre avec `retour_prevu_le = aujourd'hui + duree_pret_jours`.
  - Si l'index unique réagit (deux clics simultanés), transformer l'erreur en message lisible.
- [ ] **B5. Liste et fiche des emprunts.**
  - `Emprunt::lister($filtres, $page)` : filtres (en cours, en retard, rendus), recherche (client, livre), tri, pagination.
  - `detail` : entête (client, saisi par, date) + toutes les lignes avec leur statut, en **une seule requête** avec jointures (pas de problème N+1). 404 si l'id n'existe pas.
  - La fiche client (B2) affiche aussi ses emprunts en cours (`Emprunt::parClient($id)`).
- [ ] **B6. Rendre un livre.** `rendreLigne` : renseigne `rendu_le` sur la ligne, refuse une ligne déjà rendue, journalise, message de succès.
- [ ] **B7. Tableau de bord** (`TableauBordController::index`).
  - **Utilisateur** : retards du jour et derniers emprunts saisis.
  - **Gestionnaire et admin** : livres au total / disponibles / empruntés / **en retard**, nombre de clients, emprunts de la période choisie (7 ou 30 jours), liste des retards, et **un graphique** (ex. emprunts par jour sur 30 jours, barres) avec une bibliothèque simple à justifier (ex. Chart.js).
  - Chaque chiffre affiche sa date de calcul. Les totaux doivent être **identiques** à ceux des listes (mêmes requêtes).

---

# PHASE 3 : Niveau 3 (avancé)

## A

- [x] **A8. Mot de passe oublié** (`AuthController`, modèle `Jeton`) : jetons aléatoires stockés sous forme de hash SHA-256, expiration UTC à une heure, invalidation des anciens, réponse identique que le compte existe ou non, formulaire CSRF et réinitialisation sans connexion automatique. Le lien est écrit dans `data/emails.log` (pas d’envoi réel).
- [x] **A9. Journal** (`JournalController::liste`, gestionnaire) : date UTC, utilisateur, action, entité; filtre par action et pagination. Stockage JSONL dans `data/journal.jsonl`, puisque la correction du projet interdit de modifier le schéma ou d’ajouter un modèle `Journal`.
- [x] **A10. Corbeille des livres et des comptes** : filtres Actifs/Supprimés/Tous sur `/livres` et `/comptes`, boutons **Restaurer** réservés aux rôles de gestion concernés; suppressions, changements de rôle et restaurations journalisés.

## B

- [ ] **B8. Historique.**
  - `Emprunt::historiqueLivre($idLivre)` : tous les emprunts passés d'un livre (client, dates, rendu), et partial `emprunts/_historique.php`. **A l'inclut** dans la fiche livre (une ligne).
  - La fiche client (B2) affiche **tous** ses emprunts, pas seulement ceux en cours.
- [ ] **B9. Corbeille des clients** : filtre « Supprimés » sur `/clients` + bouton **Restaurer** (`ClientController::restaurer`), journalisé.

### Procédure « mot de passe oublié » (A8)

1. `POST /mot-de-passe-oublie` : cherche le compte. Si trouvé, `Jeton::creer($idUtilisateur)` génère `bin2hex(random_bytes(32))`, **stocke son hash sha256** avec une expiration d'**1 heure** (en **UTC**), invalide les anciens jetons du compte, et le lien est écrit dans `data/emails.log` (pas de vrai e-mail : point ouvert à signaler). Message **identique** que le compte existe ou non.
2. `GET /reinitialisation/@jeton` : `Jeton::verifier($brut)` **lit seulement** (jeton connu, non expiré, non utilisé) et affiche le formulaire, sinon un message d'erreur.
3. `POST /reinitialisation/@jeton` : revérifie, hashe le nouveau mot de passe, puis `Jeton::consommer($brut)` marque `utilise_le`. Redirection vers la connexion **sans** connecter automatiquement. Le formulaire contient le jeton CSRF.

---

# PHASE 4 : Livrables communs (A et B, les deux participent à tout)

Chacun doit savoir présenter l'ensemble : répartir la rédaction, mais **relire la partie de l'autre**.

- [ ] **C1. Note de recherche** (`docs/recherche.md`) : **une réponse de 3 à 5 lignes par piste**, avec au moins **une source fiable** ; chaque choix technique justifié ; chaque valeur chiffrée (longueur de mot de passe, contraste, taille tactile, durée du jeton) appuyée sur une source ; les **points ouverts** signalés (inscription ouverte qui donne le rôle utilisateur, e-mails écrits dans un fichier). Pistes : mot de passe, session ou jeton, authentification vs autorisation, routes, pagination client ou serveur, N+1, validation, double envoi, suppression logique ou définitive, indicateurs et graphique, vérification supplémentaire du profil, états d'écran, erreurs sans détail technique.
- [ ] **C2. Schéma du modèle de données** (`docs/modele.md`) : diagramme des tables et liste des attributs, types, clés et contraintes (à partir de `schema.sql`).
- [ ] **C3. Tableau des droits** : reprendre le tableau de ce fichier dans la note.
- [ ] **C4. Design** : persona et parcours utilisateur, organisation du menu, charte graphique (couleurs, typographie), grille et échelle d'espacement, contraste minimal et taille des zones tactiles (sources), mini design system (boutons, champs, tableaux, messages), **états** de chaque composant (normal, survol, focus, désactivé, erreur).
- [ ] **C5. Maquettes** de l'interface (outil au choix, à justifier) : connexion, liste clients, fiche client, formulaire d'emprunt, liste des livres, tableau de bord. Test avec 3 à 5 personnes, résultats notés.
- [ ] **C6. README** à jour (installation, lancement, comptes de test).
- [ ] **F1.** Supprimer la route `/dev/connexion`.
- [ ] **F2. Scénario de démonstration** (à répéter à deux) : s'inscrire → créer un client et un emprunt → filtrer une liste → tenter une action interdite → supprimer avec confirmation → consulter le tableau de bord.
- [ ] **F3. Tests de sécurité** : changer l'id dans l'URL, appeler une route gestionnaire ou admin avec un rôle insuffisant, poster sans jeton CSRF, 6 connexions échouées, ouvrir un id inexistant, emprunter deux fois le même livre.

## Couverture du cahier des charges

| Besoin | Tâches |
|---|---|
| Authentification | A1, A2, A8 |
| Autorisation (4 rôles, tableau des droits) | S4, A3, C3 |
| Navigation | S8, S12, S13 |
| Liste | A3, A4, B1, B5 |
| Détail | A5, B2, B5, B8 |
| Formulaire | A1, A6, A7, B2, B4 |
| Suppression | A3, A6, B3, A10, B9 |
| Tableau de bord (indicateurs + graphique) | B7 |
| Profil et paramètres | A7 |
| Retour utilisateur (succès, erreur, chargement, vide) | S11, S12 |
| Données (attributs, types, clés, schéma) | `schema.sql`, C2 |
| Design d'interface | C4, C5 |



# Correction todo
pdo() est db() pour se conencter a la base
pas de journal (modele)
pas de Flash, tout les flash se font sans centraliser le component. Meme chose pour Vue, pas de Vue. 
Auth est deja donne par AuthController et autre dans le project. 
on utilise les validator deja existant dans le projet.
La couche services sert a stocker certaines fonctions helpers. En realite il n y a pas de couche services. On est en architecture MVC. On passe par Data DB --> Model --> Controller --> Views. Les services sont jsute des foncitons helpers (on en aura pas besoin sauf pour Auth). De memes pour repositories, l access au donnee se fait dans les models
On suit API REST format
Ne change pas le sql , on se base sur le sql existant en etant flexible sur le todo
