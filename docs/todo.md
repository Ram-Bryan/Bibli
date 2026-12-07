# TODO : App Bibliothèque (Flight PHP + SQLite, MVC)

App ultra simple. Deux rôles : **admin** (gère membres et livres) et **membre** (emprunte et rend).
Deux développeurs : **A** et **B**. On part de zéro : seul `sql/schema.sql` existe.

## Règles pour les IA

- **Simple.** Pas de framework en plus, pas de fonctionnalité non listée.
- **MVC strict** :
  - **Modèle** = tout le SQL (requêtes préparées PDO, jamais de variable collée dans le SQL).
  - **Contrôleur** = lit la requête, vérifie les droits, valide, appelle le modèle, choisit la vue ou redirige. Pas de SQL.
  - **Vue** = HTML seulement. Pas de SQL, pas de logique métier.
- **Pas de fichier « helpers »**. Les outils communs sont de petites classes dans `app/core/` (voir le contrat plus bas). Pour échapper le HTML, les vues utilisent `htmlspecialchars()`.
- **Droits toujours vérifiés côté serveur**, au début de chaque méthode de contrôleur. Le rôle vient de la base, jamais du formulaire.
- Chaque formulaire POST contient le jeton CSRF. Chaque action affiche un message (succès ou erreur).
- Ne modifier que **ses propres fichiers**. Pour toucher ceux de l'autre, le demander.

## Git

- `main` = branche stable. Une branche par tâche (`a/inscription`, `b/liste-livres`), Pull Request relue par l'autre.
- Après avoir ajouté une classe : `composer dump-autoload`.

## Structure

```
public/index.php            démarrage : session, CSRF, erreurs, routes
app/config.php              réglages (chemin base, debug)
app/routes.php              TOUTES les routes
app/core/                   Database, Auth, Csrf, Flash, Vue
app/models/                 un fichier par table (SQL)
app/controllers/            un contrôleur par domaine
app/views/                  layout.php, partials/, un dossier par domaine
sql/schema.sql  sql/seed.sql
```

Le chargement des classes se fait avec l'autoload `classmap` de Composer (pas de namespaces).

---

# PHASE 0 : Socle commun

Les deux blocs se font **en parallèle** (un par personne), puis on merge sur `main`. Terminé quand : `main` démarre, **toutes les URL répondent** (même avec un contenu « à faire »), la base contient des données de test.

## Contrat des classes du socle

Les noms ci-dessous sont **figés** : A et B s'en servent sans attendre l'autre.

| Classe | Méthodes | Rôle |
|--------|----------|------|
| `Database` | `pdo()` | Connexion PDO unique (`foreign_keys=ON`, erreurs en exceptions, résultats associatifs) |
| `Auth` | `utilisateur()`, `estAdmin()`, `connecter($id)`, `deconnecter()`, `exigerConnexion()`, `exigerAdmin()` | Session et droits |
| `Csrf` | `jeton()`, `verifier()` | Protection des formulaires |
| `Flash` | `succes($t)`, `erreur($t)`, `afficher()`, `garderSaisie($tab)`, `saisie($champ)`, `erreursChamps($tab)`, `erreurChamp($nom)` | Messages et saisie conservée |
| `Vue` | `afficher($vue, $donnees, $titre)` | Affiche une vue dans le layout |
| `Parametre` (modèle) | `get($cle, $defaut)` | Lit la table `parametre` |
| `Journal` (modèle) | `ajouter($action, $entite, $id)` | Écrit dans `journal` avec l'utilisateur courant |
| `Utilisateur` (modèle) | `trouverParId($id)` | Seule méthode fournie par le socle, **A complète le reste** |
| `Emprunt` (modèle) | `compterEnCours($utilisateurId)`, `parUtilisateur($utilisateurId, $enCoursSeulement)` | Fournies par le socle, **B complète le reste** |

## Bloc 1 (personne A) : base et outils

- [ ] **S1. Projet** : `composer require flightphp/core`, autoload `classmap` sur `app/core`, `app/models`, `app/controllers`. Créer l'arborescence. `config.php` : chemin de la base, `debug`.
- [ ] **S2. Schéma** : finaliser `sql/schema.sql` avec les corrections suivantes.
  - Index unique « un seul emprunt en cours par livre » : `UNIQUE(livre_id) WHERE rendu_le IS NULL`.
  - Ajouter `supprime_le` à `livre`.
  - Remettre la table `journal` (acteur, action, entité, entité_id, date).
  - `tentative_connexion` : colonnes `email` et `ip` (au lieu de `utilisateur_id`).
  - `parametre` : colonnes `cle` et `valeur`.
  - Vue `v_livre_statut` : livre + auteur + catégorie + emprunt en cours + `est_emprunte` + `en_retard`.
- [ ] **S3. Données de test** (`seed.sql`) : 2 rôles, 1 admin, 2 membres (mots de passe hashés), 5 auteurs, 3 catégories, 10 livres, 3 emprunts (dont 1 en retard), paramètres : `max_echecs=5`, `blocage_minutes=15`, `duree_pret_jours=14`, `max_emprunts=3`.
- [ ] **S4. `Database::pdo()`** : crée la connexion au premier appel puis la réutilise.
- [ ] **S5. `Auth`** : lit `$_SESSION['utilisateur_id']`.
  - `utilisateur()` : charge l'utilisateur via `Utilisateur::trouverParId` (null si absent ou supprimé).
  - `connecter($id)` : `session_regenerate_id(true)` puis mémorise l'id.
  - `exigerConnexion()` : sinon redirige vers `/connexion`.
  - `exigerAdmin()` : sinon répond 403.
- [ ] **S6. `Csrf`** : `jeton()` crée un jeton aléatoire en session (`random_bytes`) et le renvoie. `verifier()` le compare avec `hash_equals`, 403 si faux.
- [ ] **S7. `Parametre::get`** et **`Journal::ajouter`** (modèles) comme décrit dans le contrat.
- [ ] **S8. `public/index.php`** : démarre la session, ajoute un filtre `Flight::before('start')` qui appelle `Csrf::verifier()` sur tout POST, branche la vue 404 (`notFound`) et la page d'erreur (`error` : message simple, **jamais** de détail technique hors mode debug), charge `routes.php`, lance Flight.

## Bloc 2 (personne B) : routes, vues de base, contrôleurs vides

- [ ] **S9. `app/routes.php` complet** : toutes les routes du tableau ci-dessous, branchées sur les contrôleurs. Déclarer `/membres/nouveau` et `/livres/nouveau` **avant** les routes `@id`.
- [ ] **S10. Contrôleurs vides** : créer chaque contrôleur et chaque méthode du tableau. Chaque méthode affiche simplement « À faire » avec `Vue::afficher`. Ainsi toutes les URL fonctionnent dès le jour 1.
- [ ] **S11. `Vue::afficher`** : affiche la vue demandée à l'intérieur de `layout.php`.
- [ ] **S12. `Flash`** : stocke les messages en session, les affiche **une seule fois**. `garderSaisie` / `saisie` redonnent les valeurs tapées après une erreur. Message affiché avec un texte (pas seulement une couleur).
- [ ] **S13. Layout** (`layout.php`) : en-tête avec menu **différent selon le rôle** (visiteur, membre, admin), zone des messages flash, pied de page. Partial `pagination.php` réutilisable (reçoit page courante et total de pages).
- [ ] **S14. Pages d'erreur** : `erreurs/404.php` (avec lien vers l'accueil) et `erreurs/500.php`.
- [ ] **S15. Route de développement** : `GET /dev/connexion/@id` appelle `Auth::connecter($id)`, **uniquement si `debug=true`**. Permet de tester sans attendre la connexion de A. **À supprimer en F1.**
- [ ] **S16. `Emprunt::compterEnCours` et `Emprunt::parUtilisateur`** : lecture seule, utilisées par A pour la fiche et la suppression d'un membre.

## Table des routes (contrat)

Accès : **V** = visiteur, **M** = membre connecté, **Admin** = admin seulement.

| Méthode | URL | Contrôleur::méthode | Accès |
|---------|-----|---------------------|-------|
| GET | `/` | `TableauBordController::index` | M |
| GET | `/inscription` | `AuthController::formInscription` | V |
| POST | `/inscription` | `AuthController::inscrire` | V |
| GET | `/connexion` | `AuthController::formConnexion` | V |
| POST | `/connexion` | `AuthController::connecter` | V |
| POST | `/deconnexion` | `AuthController::deconnecter` | M |
| GET | `/verification/@jeton` | `AuthController::verifierEmail` | V |
| GET | `/mot-de-passe-oublie` | `AuthController::formOubli` | V |
| POST | `/mot-de-passe-oublie` | `AuthController::envoyerOubli` | V |
| GET | `/reinitialisation/@jeton` | `AuthController::formReinit` | V |
| POST | `/reinitialisation/@jeton` | `AuthController::reinitialiser` | V |
| GET | `/profil` | `ProfilController::afficher` | M |
| POST | `/profil` | `ProfilController::modifier` | M |
| POST | `/profil/mot-de-passe` | `ProfilController::changerMotDePasse` | M |
| POST | `/profil/email` | `ProfilController::changerEmail` | M |
| GET | `/membres` | `MembreController::liste` | Admin |
| GET | `/membres/nouveau` | `MembreController::formNouveau` | Admin |
| POST | `/membres/nouveau` | `MembreController::creer` | Admin |
| GET | `/membres/@id` | `MembreController::detail` | Admin |
| GET | `/membres/@id/modifier` | `MembreController::formModifier` | Admin |
| POST | `/membres/@id/modifier` | `MembreController::modifier` | Admin |
| POST | `/membres/@id/role` | `MembreController::changerRole` | Admin |
| POST | `/membres/@id/supprimer` | `MembreController::supprimer` | Admin |
| POST | `/membres/@id/restaurer` | `MembreController::restaurer` | Admin |
| GET | `/livres` | `LivreController::liste` | M |
| GET | `/livres/nouveau` | `LivreController::formNouveau` | Admin |
| POST | `/livres/nouveau` | `LivreController::creer` | Admin |
| GET | `/livres/@id` | `LivreController::detail` | M |
| GET | `/livres/@id/modifier` | `LivreController::formModifier` | Admin |
| POST | `/livres/@id/modifier` | `LivreController::modifier` | Admin |
| POST | `/livres/@id/supprimer` | `LivreController::supprimer` | Admin |
| POST | `/livres/@id/restaurer` | `LivreController::restaurer` | Admin |
| POST | `/livres/@id/emprunter` | `EmpruntController::emprunter` | M |
| POST | `/emprunts/@id/rendre` | `EmpruntController::rendre` | M |
| GET | `/mes-emprunts` | `EmpruntController::mesEmprunts` | M |
| GET | `/emprunts` | `EmpruntController::liste` | Admin |
| GET | `/dev/connexion/@id` | (route de développement, S15) | debug |

---

# PHASE 1 : Tâches indépendantes

Chacun remplit **ses** contrôleurs, modèles et vues. `routes.php` n'est plus touché.

## Personne A : comptes et sécurité

Fichiers : `AuthController`, `ProfilController`, `MembreController` ; modèles `Utilisateur`, `Jeton`, `TentativeConnexion` ; vues `views/auth/`, `views/profil/`, `views/membres/`.
Besoins couverts : Authentification, Autorisation, Profil, Liste et Détail des membres, Suppression.

### A1. Inscription
- [ ] `AuthController::formInscription` affiche le formulaire (nom, prénom, e-mail, mot de passe).
- [ ] `AuthController::inscrire` valide côté serveur, refuse un e-mail déjà pris, appelle `Utilisateur::creer` (mot de passe hashé avec `password_hash`, rôle **membre** imposé par le serveur), crée un jeton de vérification et envoie le lien par e-mail (en dev : l'écrire dans un fichier log).

### A2. Connexion et déconnexion
- [ ] `AuthController::connecter` :
  1. Si `TentativeConnexion::estBloque($email)` : refuser **sans tester** le mot de passe.
  2. Chercher l'utilisateur par e-mail (`Utilisateur::trouverParEmail`, comptes supprimés exclus) et vérifier avec `password_verify`.
  3. Enregistrer la tentative (succès ou échec).
  4. Succès : `Auth::connecter($id)` puis redirection vers `/`.
  5. Échec : message **toujours identique** « E-mail ou mot de passe incorrect ».
- [ ] `AuthController::deconnecter` : `Auth::deconnecter()` puis redirection.

### A3. Limite de tentatives (modèle `TentativeConnexion`)
- [ ] `ajouter($email, $ip, $succes)` : ajoute une ligne.
- [ ] `estBloque($email)` : vrai si le nombre d'échecs des `blocage_minutes` dernières minutes atteint `max_echecs` (valeurs lues avec `Parametre::get`). Marche aussi pour un e-mail inconnu.

### A4. Jetons (modèle `Jeton`)
- [ ] `creer($utilisateurId, $type)` : génère un jeton aléatoire, **stocke son hash** (sha256) avec une expiration d'1 heure, renvoie le jeton brut pour le lien.
- [ ] `consommer($jetonBrut, $type)` : retrouve le hash, vérifie qu'il n'est ni expiré ni déjà utilisé, le marque utilisé, renvoie l'utilisateur concerné (ou null).
- [ ] `AuthController::verifierEmail` : consomme le jeton puis renseigne `email_verifie_le`.
- [ ] `AuthController::formOubli` / `envoyerOubli` : demande l'e-mail et envoie un lien. Message **identique** que l'e-mail existe ou non.
- [ ] `AuthController::formReinit` / `reinitialiser` : nouveau mot de passe (consomme le jeton, hash, redirige vers la connexion).

### A5. Profil
- [ ] `ProfilController::afficher` / `modifier` : nom, prénom, langue.
- [ ] `ProfilController::changerMotDePasse` : exige l'**ancien** mot de passe, enregistre le nouveau hashé.
- [ ] `ProfilController::changerEmail` : remet `email_verifie_le` à NULL et envoie un nouveau lien de vérification.
- [ ] Le rôle n'est **pas modifiable** depuis le profil.

### A6. Gestion des membres (admin)
- [ ] `MembreController::liste` : `Utilisateur::lister($filtres, $page)` avec recherche (nom, e-mail), filtre par rôle, tri par colonne, pagination de 20. Message si la liste est vide.
- [ ] `MembreController::detail` : infos du membre + emprunts en cours + historique (via `Emprunt::parUtilisateur`). 404 si l'id n'existe pas.
- [ ] `formNouveau` / `creer` et `formModifier` / `modifier` : champs typés, erreurs précises par champ, saisie conservée.
- [ ] `MembreController::changerRole` : change le rôle, journalisé.
- [ ] `MembreController::supprimer` : **suppression logique** (`supprime_le`), journalisée. Refusée si le membre a un emprunt en cours (`Emprunt::compterEnCours`), si c'est le dernier admin, ou si l'admin se supprime lui-même.
- [ ] `MembreController::restaurer` : remet `supprime_le` à NULL.

---

## Personne B : livres et emprunts

Fichiers : `LivreController`, `EmpruntController`, `TableauBordController` ; modèles `Livre`, `Auteur`, `Categorie`, `Emprunt` (le reste) ; vues `views/livres/`, `views/emprunts/`, `views/tableau_bord/`.
Besoins couverts : Liste, Détail, Formulaire, Suppression, Tableau de bord, Retour utilisateur.

### B1. Auteurs et catégories
- [ ] `Auteur::trouverOuCreer($nom)` : cherche sans tenir compte de la casse, crée si absent, renvoie l'id.
- [ ] `Categorie::toutes()` : pour la liste déroulante.

### B2. Liste des livres
- [ ] `LivreController::liste` : `Livre::lister($filtres, $page)` lit la vue `v_livre_statut` (titre, auteur, catégorie, statut, échéance).
- [ ] Recherche (titre, auteur), filtres (catégorie, disponibilité), tri par colonne, pagination de 20. Tri et filtres sur **toute** la liste, conservés dans l'URL.
- [ ] Les livres supprimés n'apparaissent pas. Message si le résultat est vide.

### B3. Détail d'un livre
- [ ] `LivreController::detail` : `Livre::trouver($id)` + statut actuel. L'**admin** voit aussi l'emprunteur actuel et l'historique des emprunts du livre. 404 si l'id n'existe pas.
- [ ] Les boutons (Emprunter, Modifier, Supprimer) dépendent du rôle et du statut, mais chaque action est **revérifiée côté serveur**.
- [ ] Lien de retour vers la liste, avec la recherche et les filtres conservés.

### B4. Création et modification (admin)
- [ ] `formNouveau` / `creer`, `formModifier` / `modifier` : titre, auteur (saisie libre), catégorie, ISBN, année, description.
- [ ] Validation serveur : titre et auteur obligatoires, ISBN unique, année plausible. Erreurs par champ, saisie conservée. Bouton désactivé après clic (double envoi).

### B5. Suppression d'un livre (admin)
- [ ] `LivreController::supprimer` : confirmation d'abord, puis **suppression logique**, journalisée. Refusée si le livre est actuellement emprunté.
- [ ] `LivreController::restaurer` : remet `supprime_le` à NULL.

### B6. Emprunter
- [ ] `Emprunt::creer($livreId, $utilisateurId)` : dans une **transaction** :
  1. Le livre existe et n'est pas supprimé.
  2. Il n'a pas d'emprunt en cours.
  3. Le membre a moins de `max_emprunts` emprunts en cours.
  4. Création de l'emprunt avec `retour_prevu_le = aujourd'hui + duree_pret_jours`.
- [ ] `EmpruntController::emprunter` : appelle le modèle avec l'utilisateur connecté, puis message de succès ou message d'erreur qui explique le refus. Si l'index unique déclenche une erreur (deux clics simultanés), la transformer en message lisible.

### B7. Rendre
- [ ] `Emprunt::rendre($empruntId)` : renseigne `rendu_le`. Refuse un emprunt déjà rendu.
- [ ] `EmpruntController::rendre` : autorisé seulement pour l'emprunteur ou un admin, puis message.

### B8. Mes emprunts et liste des emprunts
- [ ] `EmpruntController::mesEmprunts` : emprunts en cours (échéance, alerte si en retard) puis historique des rendus. Message si vide.
- [ ] `EmpruntController::liste` (admin) : filtres (en cours, en retard, rendus), recherche par membre ou livre, tri, pagination. Bouton « Rendre » sur les emprunts en cours.

### B9. Tableau de bord
- [ ] `TableauBordController::index` :
  - **Admin** : nombre de livres, disponibles, empruntés, en retard, nombre de membres, emprunts de la période choisie (7 ou 30 jours), liste des retards avec lien vers le livre.
  - **Membre** : ses emprunts en cours et ses retards, avec un raccourci vers les livres.
- [ ] Chaque chiffre affiche sa date de calcul. Les totaux doivent être **identiques** à ceux des listes (mêmes requêtes sur la vue).

---

# PHASE 2 : Finition (A et B ensemble)

- [ ] **F1.** Supprimer la route `/dev/connexion`.
- [ ] **F2.** Parcours complet : inscription, vérification e-mail, connexion, emprunt, retour, suppression, déconnexion.
- [ ] **F3.** Tests de sécurité : changer l'id dans l'URL, appeler une route admin en tant que membre, poster sans jeton CSRF, 6 connexions échouées, ouvrir un id inexistant.
- [ ] **F4.** Chaque action donne un message ; liste vide = message ; rien ne repose sur la couleur seule.
- [ ] **F5.** README : installation, lancement, compte admin de test.

## Checklist des 10 besoins

| # | Besoin | Où |
|---|--------|----|
| 1 | Authentification | A1 à A4 |
| 2 | Autorisation | S5, A6, B3 à B7 |
| 3 | Navigation | S9, S13, S14 |
| 4 | Liste | A6, B2, B8 |
| 5 | Détail | A6, B3 |
| 6 | Formulaire | A1, A5, A6, B4 |
| 7 | Suppression | A6, B5 |
| 8 | Tableau de bord | B9 |
| 9 | Profil et paramètres | A5 |
| 10 | Retour utilisateur | S12, F4 |



# Correction todo
pdo() est db() pour se conencter a la base
pas de journal (modele)
pas de Flash, tout les flash se font sans centraliser le component. Meme chose pour Vue, pas de Vue. 
Auth est deja donne par AuthController et autre dans le project. 
on utilise les validator deja existant dans le projet.
La couche services sert a stocker certaines fonctions helpers. En realite il n y a pas de couche services. On est en architecture MVC. On passe par Data DB --> Model --> Controller --> Views. Les services sont jsute des foncitons helpers (on en aura pas besoin sauf pour Auth). De memes pour repositories, l access au donnee se fait dans les models
On suit API REST format
Ne change pas le sql , on se base sur le sql existant en etant flexible sur le todo