# TODO : Webservices REST versionnés (TP) pour Bibli

On expose les **livres** en JSON, en v1 puis en v2, sans casser la v1. Le modèle `Livre` existe déjà : on le **réutilise**, on n'en crée pas un second.

**Ressource choisie : `livres`** (à la place de `commandes` du TP). Raison : c'est la seule ressource qui a un vrai CRUD complet (création, modification, suppression, filtre par statut, pagination). Les emprunts ont des règles trop particulières (plusieurs lignes, pas de modification).

## Règles pour les IA

- **Aucun SQL** dans les contrôleurs d'API ni dans les présentateurs : tout passe par le modèle.
- Les pages web **ne doivent pas changer** : après chaque PR, vérifier que `/livres` s'affiche comme avant.
- Le contrôleur lit la requête, vérifie les droits, appelle le modèle puis **un présentateur**, et répond avec `Reponse`.
- Ne modifier que **ses propres fichiers** pendant les phases parallèles.

## Règles des commits (important)

1. **Une branche par partie**, créée depuis `etape-1-webservice` : `api/p4-ecriture`, `api/p7-v2`...
2. Sur la branche, on peut faire autant de commits de travail qu'on veut (`wip: ...`).
3. **Une partie est terminée** quand sa PR est **relue par l'autre** et **fusionnée en squash** dans `etape-1-webservice`, avec le **message officiel** de la partie (tableau ci-dessous). C'est ce commit qui compte pour le rendu.
4. **L'ordre entre parties est libre** quand elles ne dépendent pas l'une de l'autre. Sinon, respecter la colonne « Dépend de ».
5. Quand les deux travaillent sur la **même partie**, ils poussent sur la **même branche** (fichiers différents). **Celui qui termine en dernier** ouvre la PR et la fusionne après relecture.
6. Tags : `v0` au tout début, `v1.0-api` à la toute fin.

## Contrats (figés avant de se séparer)

### Ligne brute renvoyée par le modèle

Clés : `id`, `titre`, `isbn`, `annee`, `description`, `auteur_id`, `auteur`, `categorie_id`, `categorie`, `est_emprunte` (0/1), `retour_prevu_le`, `cree_le`. Les livres supprimés (`supprime_le`) ne sont jamais renvoyés.

### Format v1 (figé : il ne doit plus jamais changer)

```json
{ "id": 3, "titre": "1984", "auteur": "George Orwell", "categorie": "Science-fiction",
  "isbn": "9782070368228", "annee": 1949, "statut": "emprunte",
  "retour_prevu_le": "2026-12-19", "cree_le": "2026-12-01 09:00:00" }
```

`statut` vaut `disponible` ou `emprunte`. Erreur v1 : `{ "erreur": "annee : entre 1000 et 2027" }`.

### Format v2 (cahier des changements adapté aux livres)

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe | `[ {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Champ date renommé | `cree_le` | `date_creation` |
| 3 | Forme composée | `"auteur": "George Orwell"` | `"auteur": { "id": 3, "nom": "George Orwell" }` (idem `categorie`, ou `null`) |
| 4 | Pagination | aucune | `?page=1&limite=10`, `meta: { page, limite, total }` (limite max 100) |
| 5 | Filtre | aucun | `?statut=disponible`, `emprunte` ou `retard` (autre valeur : 400) |
| 6 | Erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": { "titre": "obligatoire" } } }` |

Le corps d'**écriture** (POST, PUT) est **le même en v1 et en v2** : `titre`, `auteur` (nom), `categorie` (libellé, facultatif), `isbn`, `annee`, `description`. Seuls la lecture et les erreurs changent.

### Signatures partagées

| Classe | Méthode | Rôle |
|---|---|---|
| `Reponse` | `ok($data, $code = 200)` | Réponse JSON |
| `Reponse` | `erreur($message, $code)` | Erreur au format v1 |
| `Reponse` | `erreurV2($code, $message, $champs = [], $http = 400)` | Erreur au format v2 |
| `Auth` | `exigerConnexionApi()` | 401 en JSON si non connecté (pas de redirection) |
| `Auth` | `exigerRoleApi($code)` | 403 en JSON si le rôle est insuffisant |
| `Livre` | `lister(?string $statut = null, ?int $limite = null, int $decalage = 0)` | Lignes brutes |
| `Livre` | `compter(?string $statut = null)` | Total pour la pagination |
| `Livre` | `trouver(int $id): ?array` | Ligne brute ou `null` |
| `Livre` | `creer(array $data): int` | Id créé |
| `Livre` | `modifier(int $id, array $data): bool` | `false` si absent |
| `Livre` | `supprimer(int $id): bool` | Suppression **logique** |
| `Livre` | `estEmprunte(int $id): bool` | Pour répondre 409 |
| `Livre` | `valider(array $data, ?int $idExistant = null): array` | `[]` si valide, sinon `champ => message` |
| `LivrePresenterV1/V2` | `presenter(array $ligne): array` | Ligne brute vers JSON de la version |

### Droits et codes HTTP

| Action | Rôle minimum | Succès | Échecs |
|---|---|---|---|
| Lister, lire | utilisateur | 200 | 401, 404 |
| Créer | gestionnaire | 201 + en-tête `Location` | 400, 401, 403 |
| Modifier (PUT) | gestionnaire | 200 | 400, 401, 403, 404 |
| Supprimer | gestionnaire | 204 sans corps | 401, 403, 404, **409** (livre emprunté) |

## Plan

| Partie | Contenu | Dépend de | Qui | Message de commit officiel |
|---|---|---|---|---|
| P0 | Préparation | | A + B | tag `v0` |
| P1 | Isoler le modèle | P0 | A (B relit) | `refactor: extraction du modèle Livre` |
| P2 | `GET /api/v1/livres` | P1 | A | `feat(api): GET /api/v1/livres` |
| P3 | Codes HTTP, 404 JSON | P1 | B | `feat(api): réponses d'erreur JSON` |
| S5 | Sécurité de l'API (extra) | P1 | B | `feat(api): authentification et CSRF de l'API` |
| P4 | POST, PUT, DELETE v1 | P2, P3, S5 | A | `feat(api): création, modification, suppression` |
| P5 | Validation partagée | P4 (pour finir) | B | `feat(api): validation partagée` |
| P6 | Classement des changements | aucune | B | `docs: classement des changements (partie 6)` |
| P7 | Version 2 | P4, P5 | A + B | `feat(api): version 2` |
| P8 | Dépréciation de la v1 | P4 | B | `feat(api): dépréciation de la v1` |
| P9 | `docs/API.md` | P7, P8 | A + B | `docs: documentation de l'API` |
| Fin | Contrôle et tag | tout | A + B | tag `v1.0-api` |

## Déroulement en vagues

```
Vague 0 (ensemble)   P0 ─▶ P1 ─┬─▶ P2 (A)  ─┐
                               ├─▶ P3 (B)  ─┼─▶ SYNC-1
                               └─▶ S5 (B)  ─┘
Vague 1 (parallèle)  A : P4 ───────────────┐
                     B : P5 (modèle) + P6 ──┴─▶ SYNC-2 ─▶ B termine P5 ─▶ SYNC-3 (tests de référence)
Vague 2 (parallèle)  A : P7 côté modèle et v2   ┐
                     B : P7 présentateurs, erreurs, tests, puis P8 ┴─▶ SYNC-4
Vague 3 (parallèle)  A : P9 section v1  /  B : P9 section v2 ─▶ Fin
```

**Points de synchronisation** (on attend l'autre avant de continuer) :
- **SYNC-1** : P1, P2, P3 et S5 sont fusionnées. Tout le monde fait `git pull`.
- **SYNC-2** : P4 est fusionnée. B peut brancher la validation sur les routes.
- **SYNC-3** : P5 est fusionnée **et** les réponses de référence de la v1 sont commitées (`tests/reference/`). **Personne ne touche au modèle pour la v2 avant ce point.**
- **SYNC-4** : P7 et P8 sont fusionnées.

---

# VAGUE 0 : Socle (ensemble)

## P0. Préparation (A + B)

- [ ] Créer la branche `etape-1-webservice`, poser le tag `v0`, pousser les deux.
- [ ] Vérifier que l'application démarre, que les pages `/livres` s'affichent, et que `curl` marche.
- [ ] **Terminé quand** : le tag `v0` existe sur le dépôt distant. **Commit officiel** : le tag.

## P1. Isoler le modèle (A écrit, B relit)

- [ ] Auditer : aucun SQL ne doit rester dans `app/routes.php`, les contrôleurs web ou les vues. Sinon, le déplacer dans `Livre`.
- [ ] Compléter `Livre` avec les méthodes du tableau des signatures (`trouver`, `creer`, `modifier`, `supprimer`, `estEmprunte`, `lister`, `compter`, `valider` vide pour l'instant qui renvoie `[]`).
- [ ] Les lignes brutes contiennent toutes les clés du contrat (ajouter `cree_le` et `description` à la vue ou à la requête si elles manquent).
- [ ] Brancher les pages web sur ces méthodes. Le web doit s'afficher **exactement comme avant**.
- [ ] **Terminé quand** : PR relue par B, pages web inchangées, plus de SQL hors du modèle. **Commit** : `refactor: extraction du modèle Livre`.

## P2. Première route API (A)

- [ ] Créer `app/api/routes.php` (chargé depuis `index.php`) avec deux groupes **déjà déclarés** : `/api/v1` et `/api/v2` (v2 vide pour l'instant).
- [ ] Créer `LivreControllerV1` avec `lister` (renvoie la liste) et `lire` (renvoie un livre).
- [ ] Créer `LivrePresenterV1` qui transforme une ligne brute en objet v1.
- [ ] Répondre aux 2 questions du TP dans `Suivi-TP-Webservice.md` : table vide (JSON valide ?), différences entre `/livres` et le JSON.
- [ ] **Terminé quand** : `curl -i /api/v1/livres` renvoie `200`, `Content-Type: application/json` et un JSON valide (à tester après la fusion de S5 qui ajoute la connexion). **Commit** : `feat(api): GET /api/v1/livres`.

## P3. Codes HTTP et erreurs JSON (B)

- [ ] Créer `app/api/Reponse.php` : `ok()` et `erreur()` (et la signature `erreurV2()` qui sera complétée en P7).
- [ ] Compléter `lire()` : `404` JSON si l'id n'existe pas (ou si le livre est supprimé).
- [ ] `Flight::map('notFound')` : sous `/api`, répondre en **JSON**, sinon garder la page 404 HTML existante. Idem pour la page d'erreur 500 : JSON sous `/api`, sans détail technique.
- [ ] **Terminé quand** : `/api/v1/livres/99999` et `/api/v1/inconnu` renvoient `404` + JSON, et `/page-inconnue` renvoie toujours la page HTML. **Commit** : `feat(api): réponses d'erreur JSON`.

## S5. Sécurité de l'API (B) : adaptation de notre projet

Le TP ne le demande pas, mais notre API ne doit pas être ouverte à tout le monde.

- [ ] `POST /api/session` : connexion en JSON (`email`, `mdp`). Mêmes règles que la connexion web (limite de tentatives, comptes supprimés refusés, message d'erreur identique). Pose le cookie de session.
- [ ] `GET /api/session` : renvoie l'utilisateur connecté et son **jeton CSRF** (`csrf`).
- [ ] `Auth::exigerConnexionApi()` (401 JSON) et `Auth::exigerRoleApi($code)` (403 JSON).
- [ ] Dans `index.php`, étendre le filtre CSRF : sous `/api`, toute requête **autre que GET** doit porter l'en-tête `X-CSRF-Token` valide (sinon 403 JSON).
- [ ] `tests/lib.sh` : fonctions `reset_db` (recrée la base depuis `sql/schema.sql`), `login` (connexion avec un fichier de cookies) et `appel` (curl avec cookie et jeton CSRF).
- [ ] **Terminé quand** : une requête sans connexion renvoie `401`, un POST sans jeton renvoie `403`, et `login` suivi d'un GET marche. **Commit** : `feat(api): authentification et CSRF de l'API`.

**SYNC-1** : tout est fusionné, `git pull`.

---

# VAGUE 1 : Écriture et validation (parallèle)

## P4. POST, PUT, DELETE en v1 (A)

- [ ] `creer` : lit le corps JSON (`400` si invalide), crée, répond `201` avec l'objet et l'en-tête `Location: /api/v1/livres/{id}`.
- [ ] `modifier` (PUT) : vérifie que le livre existe (`404`), met à jour, répond `200` avec l'objet.
- [ ] `supprimer` : `404` si absent, **`409` si le livre est emprunté** (`Livre::estEmprunte`), sinon suppression logique et `204` **sans corps**.
- [ ] Droits : gestionnaire minimum (`Auth::exigerRoleApi('gestionnaire')`). Chaque écriture est journalisée comme sur le web.
- [ ] Vérifier avec les 3 commandes `curl` du TP : après chaque appel, la page web `/livres` reflète le changement.
- [ ] **Terminé quand** : les 3 routes répondent avec les bons codes et la page web montre les changements. **Commit** : `feat(api): création, modification, suppression`.

## P5. Validation partagée (B)

Début en parallèle de P4, fin après **SYNC-2**.

- [ ] **Avant SYNC-2** : écrire `Livre::valider($data, $idExistant)` : titre obligatoire (200 caractères max), auteur obligatoire, année entre 1000 et l'année suivante si renseignée, ISBN de 10 ou 13 chiffres si renseigné et **unique** (en ignorant le livre lui-même pour une modification). Brancher le **formulaire web** dessus : une règle modifiée une fois s'applique partout.
- [ ] **Après SYNC-2** : appeler `valider` dans `creer` et `modifier` de `LivreControllerV1`. En cas d'erreur : `400` et `{ "erreur": "champ : message" }`.
- [ ] **Terminé quand** : `curl` avec `{"titre":"","annee":3000}` renvoie `400` avec un message, et le formulaire web applique les mêmes règles. **Commit** : `feat(api): validation partagée`.

## P6. Classement des changements (B)

- [ ] Dans `Suivi-TP-Webservice.md`, classer les 6 changements du TP en « compatible » ou « cassant », avec une phrase de justification chacun.
- [ ] **Terminé quand** : les 6 lignes sont remplies et relues par A. **Commit** : `docs: classement des changements (partie 6)`.

## Tests de référence de la v1 (A, juste après SYNC-2 et P5)

- [ ] `tests/v1.sh` : au moins 6 appels (liste, un livre, 404, création, validation 400, suppression, 409) sur une base **recréée** avec `reset_db`.
- [ ] Enregistrer les réponses dans `tests/reference/` et les **commiter**. Les dates relatives du seed changent chaque jour : retirer les champs `retour_prevu_le` et `cree_le` avant comparaison (avec `jq`).

**SYNC-3** : P5 fusionnée et références commitées. À partir de maintenant, la v1 est gelée : `diff` doit rester vide.

---

# VAGUE 2 : Version 2 et dépréciation (parallèle)

## P7. Version 2 (A + B, branche commune `api/p7-v2`)

**A : modèle, contrôleur et routes**
- [ ] Étendre `Livre::lister` et `Livre::compter` avec le filtre `statut` (`disponible`, `emprunte`, `retard`) et la pagination. Les paramètres sont **facultatifs** : les appels existants (web et v1) ne changent pas.
- [ ] `LivreControllerV2` : `lister` (enveloppe `data` + `meta`, `?page`, `?limite`, `?statut`), `lire`, `creer`, `modifier`, `supprimer`. Mêmes droits et mêmes codes que la v1.
- [ ] Déclarer les routes dans le groupe `/api/v2`.

**B : présentateurs, erreurs et tests**
- [ ] `LivrePresenterV2` : `auteur` et `categorie` en objets, `cree_le` renommé `date_creation`.
- [ ] Brancher `LivrePresenterV1` dans `LivreControllerV1` avec `array_map` (sans changer la réponse).
- [ ] Compléter `Reponse::erreurV2` et la validation détaillée `champs` (code `VALIDATION`, et `PARAMETRE_INVALIDE` pour un `statut` inconnu).
- [ ] `tests/v2.sh` : liste paginée, filtre, objet composé, erreur v2.
- [ ] Répondre aux 3 questions du TP dans le fichier de suivi (A et B en répondent chacun à une partie).

**Terminé quand** :
- `tests/v1.sh` rejoué : `diff` avec `tests/reference/` **vide**.
- `curl "/api/v2/livres?page=1&limite=5&statut=disponible"` respecte les 6 changements.
- Les pages web sont inchangées.

**Commit** : `feat(api): version 2` (squash de la PR, ouverte par celui qui finit en dernier).

## P8. Dépréciation de la v1 (B, après SYNC-2)

- [ ] `app/api/DeprecationMiddleware.php` : en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.
- [ ] Passer le middleware en **3e argument** du groupe `/api/v1` uniquement.
- [ ] **Terminé quand** : `curl -i /api/v1/livres` montre les 3 en-têtes, `/api/v2/livres` ne les a pas, et `/api/v9/livres` renvoie `404` JSON. **Commit** : `feat(api): dépréciation de la v1`.

**SYNC-4** : P7 et P8 fusionnées.

---

# VAGUE 3 : Documentation et fin (parallèle)

## P9. `docs/API.md` (A + B, branche `api/p9-docs`)

- [ ] **A** : routes de la v1 (verbe, adresse, description, codes) avec un exemple `curl` et sa réponse pour chacune, et le **calendrier** (date de dépréciation, `Sunset`).
- [ ] **B** : routes de la v2 avec exemples, **tableau des différences v1 / v2**, **conseil de migration** en 5 lignes maximum.
- [ ] Ensemble : section sur l'**authentification** (`POST /api/session`, cookie, en-tête `X-CSRF-Token`) et les codes d'erreur.
- [ ] **Terminé quand** : quelqu'un d'extérieur peut appeler l'API avec ce seul document. **Commit** : `docs: documentation de l'API`.

## Fin (A + B)

- [ ] Remplir `Suivi-TP-Webservice.md` : sa propre partie chacun, section **usage de l'IA** (une ligne par usage) et un exemple de réponse fausse de l'IA.
- [ ] Ajouter une section « API » dans le `README` (lien vers `docs/API.md`, lancement de `tests/*.sh`).
- [ ] Relancer `tests/v1.sh` et `tests/v2.sh` sur une base neuve, et vérifier qu'aucun SQL ne se trouve dans `app/api/`.
- [ ] Poser le tag `v1.0-api` sur `etape-1-webservice` et pousser.

---

# Checklist des commits

Tous doivent exister dans l'historique de `etape-1-webservice` (l'ordre importe peu) :

- [ ] tag `v0`
- [ ] `refactor: extraction du modèle Livre`
- [ ] `feat(api): GET /api/v1/livres`
- [ ] `feat(api): réponses d'erreur JSON`
- [ ] `feat(api): authentification et CSRF de l'API` (extra)
- [ ] `feat(api): création, modification, suppression`
- [ ] `feat(api): validation partagée`
- [ ] `docs: classement des changements (partie 6)`
- [ ] `feat(api): version 2`
- [ ] `feat(api): dépréciation de la v1`
- [ ] `docs: documentation de l'API`
- [ ] tag `v1.0-api`

# Partie 10 (facultatif, si le temps le permet)

- [ ] `GET /api` : liste des versions et leur état (`stable`, `dépréciée`).
- [ ] En-tête `X-API-Version` sur toutes les réponses.
- [ ] `405` JSON quand le verbe n'est pas autorisé sur une route existante.
- [ ] En-tête `Idempotency-Key` sur `POST /livres` (réutiliser la table `requete_idempotente`).
- [ ] `openapi.yaml` affiché dans Swagger UI.