# TODO : Webservices REST versionnés (TP) pour Bibli

On expose les **emprunts** en JSON, en v1 puis en v2, sans casser la v1. L'emprunt est la « commande » du TP : un emprunt (`emprunt`) contient plusieurs lignes (`emprunt_fille`), une par livre. Le modèle `Emprunt` existe déjà : on le **réutilise**, on n'en crée pas un second.

**Pourquoi c'est important de passer par le modèle :** la création, les retours et l'annulation écrivent dans `historique_statut_emprunt`; les opérations sont aussi consignées dans `journal`. Une modification de client ou d'échéance est inscrite dans le journal uniquement, car `historique_statut_emprunt` ne trace que les changements de statut.

## Règles pour les IA

- **Aucun SQL** dans les contrôleurs d'API ni dans les présentateurs : tout passe par le modèle.
- Les pages web **ne doivent pas changer** : après chaque PR, vérifier que `/emprunts` et la fiche d'un emprunt s'affichent comme avant.
- Le contrôleur lit la requête, vérifie les droits, appelle le modèle puis **un présentateur**, et répond avec `Reponse`.
- **Pas de problème N+1** : les lignes de tous les emprunts d'une page se chargent en **une seule requête** (`WHERE id_emprunt IN (...)`), pas une requête par emprunt.
- Ne modifier que **ses propres fichiers** pendant les phases parallèles.

## Règles des commits (important)

1. **Une branche par partie**, créée depuis `etape-1-webservice` : `api/p4-ecriture`, `api/p7-v2`...
2. Sur la branche, on peut faire autant de commits de travail qu'on veut (`wip: ...`).
3. **Une partie est terminée** quand sa PR est **relue par l'autre** et **fusionnée en squash** dans `etape-1-webservice`, avec le **message officiel** de la partie (tableau « Plan »). C'est ce commit qui compte pour le rendu.
4. **L'ordre entre parties est libre** quand elles ne dépendent pas l'une de l'autre. Sinon, respecter la colonne « Dépend de ».
5. Quand les deux travaillent sur la **même partie**, ils poussent sur la **même branche** (fichiers différents). **Celui qui termine en dernier** ouvre la PR et la fusionne après relecture.
6. Tags : `v0` au tout début, `v1.0-api` à la toute fin.

## Contrats (figés avant de se séparer)

### Statut d'un emprunt (calculé, jamais écrit à la main)

| Statut | Règle |
|---|---|
| `rendu` | Toutes les lignes ont un `rendu_le` |
| `en_retard` | Au moins une ligne non rendue dont `retour_prevu_le` est antérieure à aujourd'hui |
| `en_cours` | Sinon |

`annule` n'existe que dans l'historique : un emprunt annulé est supprimé physiquement, donc il renvoie `404`.

### Ligne brute renvoyée par le modèle

- **Liste** : `id`, `id_client`, `client_nom`, `client_prenom`, `id_utilisateur`, `utilisateur` (nom complet), `emprunte_le`, `statut`, `nb_livres`, `nb_rendus`, `echeance` (la plus proche parmi les lignes non rendues, `null` si tout est rendu).
- **Détail** : mêmes clés + `lignes` : liste de `{ id, id_livre, titre, retour_prevu_le, rendu_le }`.

### Format v1 (figé : il ne doit plus jamais changer)

```json
{ "id": 3, "client": "Léa Petit", "utilisateur": "Lucie Bernard", "statut": "en_retard",
  "nb_livres": 2, "emprunte_le": "2026-11-20 10:00:00", "echeance": "2026-12-04" }
```

Le détail (`GET /api/v1/emprunts/3`) ajoute `"lignes": [ { "id": 3, "livre": "Harry Potter...", "retour_prevu_le": "2026-12-04", "rendu_le": null } ]`.
Erreur v1 : `{ "erreur": "livres : le livre 3 n'est pas disponible" }`.

### Format v2 (cahier des changements adapté aux emprunts)

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe | `[ {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Champ date renommé | `emprunte_le` | `date_emprunt` |
| 3 | Forme composée | `"client": "Léa Petit"` | `"client": { "id": 3, "nom": "Petit", "prenom": "Léa" }` (et `"livre": { "id": 4, "titre": "..." }` dans les lignes) |
| 4 | Pagination | aucune | `?page=1&limite=10`, `meta: { page, limite, total }` (limite max 100) |
| 5 | Filtre | aucun | `?statut=en_cours`, `en_retard` ou `rendu` (autre valeur : 400) |
| 6 | Erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": { "livres": "le livre 3 n'est pas disponible" } } }` |

Les corps d'**écriture** sont **les mêmes en v1 et en v2** :
- `POST /emprunts` : `{ "id_client": 1, "livres": [3, 5] }`
- `PUT /emprunts/@id` : `{ "id_client": 2, "retour_prevu_le": "2026-12-30" }`

### Signatures partagées

| Classe | Méthode | Rôle |
|---|---|---|
| `Reponse` | `ok($data, $code = 200)` | Réponse JSON |
| `Reponse` | `erreur($message, $code)` | Erreur au format v1 |
| `Reponse` | `erreurV2($code, $message, $champs = [], $http = 400)` | Erreur au format v2 |
| `Auth` | `exigerConnexionApi()` | 401 en JSON si non connecté (pas de redirection) |
| `Auth` | `exigerRoleApi($code)` | 403 en JSON si le rôle est insuffisant |
| `Emprunt` | `lister(...)` | Lignes brutes (liste) ; conserve les filtres, recherches et tris web, avec limite/décalage facultatifs |
| `Emprunt` | `compter(?string $statut = null)` | Total pour la pagination |
| `Emprunt` | `trouver(int $id): ?array` | Ligne brute (détail) ou `null` |
| `Emprunt` | `creer(int $idClient, array $idLivres, ?int $idUtilisateur = null): int` | Crée l'emprunt et ses lignes, écrit l'historique et le journal, renvoie l'id ; conserve l'appel web |
| `Emprunt` | `modifier(int $id, array $data, int $idUtilisateur): bool` | Change le client et l'échéance des lignes **non rendues**. `false` si absent |
| `Emprunt` | `annuler(int $id, ?int $idUtilisateur = null): string` | Préserve les résultats web `annule`, `deja_rendu`, `en_retard` ou `introuvable` |
| `Emprunt` | `estTermine(int $id): bool` | Toutes les lignes sont rendues (sert au `409`) |
| `Emprunt` | `valider(array $data, ?int $idExistant = null): array` | `[]` si valide, sinon `champ => message` |
| `EmpruntPresenterV1/V2` | `presenter(array $ligne): array` | Ligne brute vers JSON de la version |

Si le modèle existant a déjà des méthodes équivalentes, **les garder** et seulement adapter les signatures sans casser les pages web.

### Droits et codes HTTP

| Action | Rôle minimum | Succès | Échecs |
|---|---|---|---|
| Lister, lire | utilisateur | 200 | 401, 404 |
| Créer | utilisateur | 201 + en-tête `Location` | 400, 401, **409** (un livre a été pris entre-temps) |
| Modifier (PUT) | gestionnaire | 200 | 400, 401, 403, 404, **409** (emprunt déjà rendu) |
| Annuler (DELETE) | gestionnaire | 204 sans corps | 401, 403, 404, **409** (emprunt déjà rendu) |

La règle exacte du `409` à l'annulation est **à aligner sur l'annulation web existante** (par défaut : refuser si l'emprunt est entièrement rendu).

## Plan

| Partie | Contenu | Dépend de | Qui | Message de commit officiel |
|---|---|---|---|---|
| P0 | Préparation | | A + B | tag `v0` |
| P1 | Isoler le modèle | P0 | A (B relit) | `refactor: extraction du modèle Emprunt` |
| P2 | `GET /api/v1/emprunts` | P1 | A | `feat(api): GET /api/v1/emprunts` |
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

- [x] Créer la branche `etape-1-webservice`, poser le tag `v0`, pousser les deux.
- [x] Vérifier que l'application démarre, que `/emprunts` et la fiche d'un emprunt s'affichent, et que `curl` marche.
- [ ] **Terminé quand** : le tag `v0` existe sur le dépôt distant. **Commit officiel** : le tag.

## P1. Isoler le modèle (A écrit, B relit)

- [x] Auditer : aucun SQL ne doit rester dans `app/routes.php`, les contrôleurs web ou les vues. Sinon, le déplacer dans `Emprunt`.
- [x] Compléter `Emprunt` avec les méthodes du tableau des signatures. `modifier` est nouvelle (le web n'a peut-être pas d'écran pour elle).
- [x] Le **statut** (`en_cours`, `en_retard`, `rendu`) est calculé **dans la requête SQL**, avec la même règle que le tableau de bord. Les lignes brutes contiennent toutes les clés du contrat.
- [ ] Brancher les pages web sur ces méthodes. Le web doit s'afficher **exactement comme avant**.
- [ ] **Terminé quand** : PR relue par B, pages web inchangées, plus de SQL hors du modèle. **Commit** : `refactor: extraction du modèle Emprunt`.

## P2. Première route API (A)

- [x] Créer `app/api/routes.php` et le charger depuis `app/bootstrap.php` (chargé par `public/index.php`), avec deux groupes **déjà déclarés** : `/api/v1` et `/api/v2` (v2 vide pour l'instant).
- [x] Créer `EmpruntControllerV1` avec `lister` (renvoie la liste) et `lire` (renvoie un emprunt avec ses lignes).
- [x] Créer `EmpruntPresenterV1` qui transforme une ligne brute en objet v1.
- [x] Répondre aux 2 questions du TP dans `Suivi-TP-Webservice.md` : table vide (JSON valide ?), différences entre la page `/emprunts` et le JSON.
- [ ] **Terminé quand** : `curl -i /api/v1/emprunts` renvoie `200`, `Content-Type: application/json` et un JSON valide (à tester après la fusion de S5 qui ajoute la connexion). **Commit** : `feat(api): GET /api/v1/emprunts`.

## P3. Codes HTTP et erreurs JSON (B)

- [ ] Créer `app/api/Reponse.php` : `ok()` et `erreur()` (et la signature `erreurV2()` qui sera complétée en P7).
- [ ] Compléter `lire()` : `404` JSON si l'id n'existe pas (un emprunt annulé n'existe plus).
- [ ] `Flight::map('notFound')` : sous `/api`, répondre en **JSON**, sinon garder la page 404 HTML existante. Idem pour la page d'erreur 500 : JSON sous `/api`, sans détail technique.
- [ ] **Terminé quand** : `/api/v1/emprunts/99999` et `/api/v1/inconnu` renvoient `404` + JSON, et `/page-inconnue` renvoie toujours la page HTML. **Commit** : `feat(api): réponses d'erreur JSON`.

## S5. Sécurité de l'API (B) : adaptation de notre projet

Le TP ne le demande pas, mais notre API ne doit pas être ouverte à tout le monde.

- [ ] `POST /api/session` : connexion en JSON (`email`, `mdp`). Mêmes règles que la connexion web (limite de tentatives, comptes supprimés et adresses non vérifiées refusés, message d'erreur identique). Pose le cookie de session.
- [ ] `GET /api/session` : renvoie l'utilisateur connecté et son **jeton CSRF** (`csrf`).
- [ ] `Auth::exigerConnexionApi()` (401 JSON) et `Auth::exigerRoleApi($code)` (403 JSON).
- [ ] Dans `index.php`, étendre le filtre CSRF : sous `/api`, toute requête **autre que GET** doit porter l'en-tête `X-CSRF-Token` valide (sinon 403 JSON).
- [x] `tests/lib.sh` : fonctions `reset_db` (recrée une base de test depuis `database/schema.sql` et `database/seed.sql` sans toucher à la base de développement), `login` (connexion avec un fichier de cookies) et `appel` (curl avec cookie et jeton CSRF).
- [ ] **Terminé quand** : une requête sans connexion renvoie `401`, un POST sans jeton renvoie `403`, et `login` suivi d'un GET marche. **Commit** : `feat(api): authentification et CSRF de l'API`.

**SYNC-1** : tout est fusionné, `git pull`.

---

# VAGUE 1 : Écriture et validation (parallèle)

## P4. POST, PUT, DELETE en v1 (A)

- [ ] `creer` (POST) : lit le corps JSON (`400` si invalide), appelle `Emprunt::creer` avec l'utilisateur connecté, répond `201` avec l'emprunt complet et l'en-tête `Location: /api/v1/emprunts/{id}`. Si l'index unique `idx_un_emprunt_en_cours` réagit (deux requêtes simultanées), répondre `409`.
- [ ] `modifier` (PUT) : vérifie que l'emprunt existe (`404`), refuse s'il est terminé (`409`), appelle `Emprunt::modifier`, répond `200` avec l'emprunt à jour.
- [ ] `supprimer` (DELETE) = **annulation** : `404` si absent, `409` si terminé, sinon `Emprunt::annuler` et `204` **sans corps**. L'historique (`annule`) et le journal sont écrits par le modèle.
- [ ] Droits : voir le tableau (`Auth::exigerRoleApi('utilisateur')` pour POST, `'gestionnaire'` pour PUT et DELETE).
- [ ] Vérifier avec les 3 commandes `curl` du TP : après chaque appel, la page web `/emprunts` reflète le changement, et la fiche montre l'historique de statut.
- [ ] Tant que P5 n'est pas fusionnée, tester seulement avec des **données valides**.
- [ ] **Terminé quand** : les 3 routes répondent avec les bons codes et la page web montre les changements. **Commit** : `feat(api): création, modification, suppression`.

## P5. Validation partagée (B)

Début en parallèle de P4, fin après **SYNC-2**.

- [x] **Avant SYNC-2** : écrire `Emprunt::valider($data, $idExistant)`.
  - **Création** : `id_client` entier, client existant et non supprimé ; `livres` tableau non vide, sans doublon ; chaque livre existe, n'est pas supprimé et est **disponible** ; livres en cours du client + nouveaux livres ≤ `max_livres_client` (paramètre).
  - **Modification** : `id_client` existant et non supprimé ; `retour_prevu_le` au format `AAAA-MM-JJ`, **pas dans le passé**.
  - Brancher le **formulaire web** d'emprunt dessus : une règle modifiée une fois s'applique partout.
- [x] **Après SYNC-2** : appeler `valider` dans `creer` et `modifier` de `EmpruntControllerV1`. En cas d'erreur : `400` et `{ "erreur": "champ : message" }` (premier message).
- [ ] **Terminé quand** : `curl` avec `{"id_client":999,"livres":[]}` renvoie `400` avec un message, et le formulaire web applique les mêmes règles. **Commit** : `feat(api): validation partagée`.

## P6. Classement des changements (B)

- [ ] Dans `Suivi-TP-Webservice.md`, classer les 6 changements du TP en « compatible » ou « cassant », avec une phrase de justification chacun.
- [ ] **Terminé quand** : les 6 lignes sont remplies et relues par A. **Commit** : `docs: classement des changements (partie 6)`.

## Tests de référence de la v1 (A, juste après SYNC-2 et P5)

- [x] `tests/v1.sh` : au moins 6 appels (liste, un emprunt, 404, création, validation 400, annulation, 409) sur une base **recréée** avec `reset_db`.
- [x] Enregistrer les réponses normalisées dans `tests/reference/`. Les dates du seed sont relatives et changent chaque jour : les champs `emprunte_le`, `echeance`, `retour_prevu_le` et `rendu_le` sont retirés avant comparaison avec `jq`.
- [ ] **À faire** : commiter les scripts et réponses de référence. Le `statut` est conservé dans les références; il est calculé à partir de dates relatives du seed.

**SYNC-3** : P5 fusionnée et références commitées. À partir de maintenant, la v1 est gelée : `diff` doit rester vide.

---

# VAGUE 2 : Version 2 et dépréciation (parallèle)

## P7. Version 2 (A + B, branche commune `api/p7-v2`)

**A : modèle, contrôleur et routes**
- [ ] Étendre `Emprunt::lister` et `Emprunt::compter` avec le filtre `statut` (`en_cours`, `en_retard`, `rendu`) et la pagination. Les paramètres sont **facultatifs** : les appels existants (web et v1) ne changent pas.
- [ ] `EmpruntControllerV2` : `lister` (enveloppe `data` + `meta`, `?page`, `?limite`, `?statut`), `lire`, `creer`, `modifier`, `supprimer`. Mêmes droits et mêmes codes que la v1.
- [ ] Déclarer les routes dans le groupe `/api/v2`.

**B : présentateurs, erreurs et tests**
- [x] `EmpruntPresenterV2` : `client` en objet, `livre` en objet dans chaque ligne, `emprunte_le` renommé `date_emprunt`.
- [x] Brancher `EmpruntPresenterV1` dans `EmpruntControllerV1` avec `array_map` (sans changer la réponse).
- [x] Compléter `Reponse::erreurV2` et la validation détaillée `champs` (code `VALIDATION`, et `PARAMETRE_INVALIDE` pour un `statut` inconnu).
- [x] `tests/v2.sh` : liste paginée, filtre, objets composés, erreur v2.
- [x] Répondre aux 3 questions du TP dans le fichier de suivi (A et B en répondent chacun à une partie).

**Terminé quand** :
- `tests/v1.sh` rejoué : `diff` avec `tests/reference/` **vide**.
- `curl "/api/v2/emprunts?page=1&limite=5&statut=en_retard"` respecte les 6 changements.
- Les pages web sont inchangées.

**Commit** : `feat(api): version 2` (squash de la PR, ouverte par celui qui finit en dernier).

## P8. Dépréciation de la v1 (B, après SYNC-2)

- [x] `app/api/DeprecationMiddleware.php` : en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.
- [x] Passer le middleware en **3e argument** du groupe `/api/v1` uniquement.
- [x] **Terminé quand** : `curl -i /api/v1/emprunts` montre les 3 en-têtes, `/api/v2/emprunts` ne les a pas, et `/api/v9/emprunts` renvoie `404` JSON. Vérifié sur le serveur local. **Commit** : `feat(api): dépréciation de la v1`.

**SYNC-4** : P7 et P8 fusionnées.

---

# VAGUE 3 : Documentation et fin (parallèle)

## P9. `docs/API.md` (A + B, branche `api/p9-docs`)

- [ ] **A** : routes de la v1 (verbe, adresse, description, codes) avec un exemple `curl` et sa réponse pour chacune, et le **calendrier** (date de dépréciation, `Sunset`).
- [ ] **B** : routes de la v2 avec exemples, **tableau des différences v1 / v2**, **conseil de migration** en 5 lignes maximum.
- [ ] Ensemble : section sur l'**authentification** (`POST /api/session`, cookie, en-tête `X-CSRF-Token`), le **statut calculé** d'un emprunt et les codes d'erreur.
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
- [ ] `refactor: extraction du modèle Emprunt`
- [ ] `feat(api): GET /api/v1/emprunts`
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

- [ ] `POST /emprunts/lignes/@id/retour` : rendre un livre (route métier, la plus utile au quotidien), en v1 et v2.
- [ ] `GET /emprunts/@id/historique` : lit `historique_statut_emprunt` (ancien et nouveau statut, utilisateur, date).
- [ ] `GET /api` : liste des versions et leur état (`stable`, `dépréciée`).
- [ ] En-tête `X-API-Version` sur toutes les réponses.
- [ ] `405` JSON quand le verbe n'est pas autorisé sur une route existante.
- [ ] En-tête `Idempotency-Key` sur `POST /emprunts` (réutiliser la table `requete_idempotente`).
- [ ] `openapi.yaml` affiché dans Swagger UI.