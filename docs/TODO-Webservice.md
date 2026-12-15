# TODO — Webservices REST avec versions

## Binôme

| Membre | Nom / identifiant |
|---|---|
| Personne A | Ianjara1019 / ETU 4011 |
| Personne B | Ram-Bryan / ETU 4175 |

Ressource principale du projet : **les emprunts**.

Règle commune : le SQL reste dans `app/models/`; les contrôleurs API servent uniquement à appeler le modèle, valider les entrées et choisir la réponse. Les différences de format entre les versions sont réalisées dans des présentateurs distincts.

## Légende

- [ ] À faire
- [x] Fait
- Rôles : **A** = Ianjara1019, **B** = Ram-Bryan

---

## Partie 0 — Préparation

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Créer la branche `etape-1-webservice` | `git branch --show-current` |
| A | [ ] Ajouter le tag `v0` | `git tag v0` |
| B | [ ] Démarrer l'application | `php -S localhost:8000 -t public` |
| B | [ ] Vérifier la page HTML des emprunts | `curl -i http://localhost:8000/emprunts` |
| A, B | [ ] Noter les résultats dans le fichier de suivi | Fichier rempli |

**Commit attendu :** aucun commit obligatoire pour cette partie.

---

## Partie 1 — Modèle partagé

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Vérifier qu'aucun SQL API n'est déjà écrit dans les routes | Recherche dans `app/routes.php` |
| A | [ ] Ajouter une méthode de validation commune à `Emprunt` | Validation appelée depuis le web |
| A | [ ] Ajouter une méthode de comptage si nécessaire pour les routes API | Requêtes préparées |
| B | [ ] Vérifier les méthodes existantes : `lister`, `trouverParId`, `creer`, `rendre`, `annuler` | Tests manuels |
| A, B | [ ] Vérifier que les pages `/emprunts` fonctionnent après les modifications | Page liste et fiche |

Validation attendue :

- `id_client` existe ;
- au moins un livre est sélectionné ;
- les livres sont disponibles ;
- les règles de limite, durée et retour restent identiques au web.

**Commit attendu :** `refactor: extraction du modèle Emprunt`

---

## Partie 2 — Routes API v1

| Responsable | Tâche | Vérification |
|---|---|---|
| B | [ ] Créer `app/api/routes.php` | Routes chargées au démarrage |
| B | [ ] Charger les routes API depuis `app/bootstrap.php` | Aucun conflit avec les routes web |
| A | [ ] Créer `app/api/v1/EmpruntControllerV1.php` | Contrôleur chargeable |
| A | [ ] Créer `app/api/v1/EmpruntPresenterV1.php` | Présentateur v1 |
| B | [ ] Ajouter `GET /api/v1/emprunts` | `200` + JSON |
| B | [ ] Ajouter `GET /api/v1/emprunts/@id` | `200` ou `404` |

Commande de vérification :

```bash
curl -i http://localhost:8000/api/v1/emprunts
curl -i http://localhost:8000/api/v1/emprunts/1
```

**Commit attendu :** `feat(api): GET /api/v1/emprunts`

---

## Partie 3 — Réponses JSON et codes HTTP

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Créer `app/api/Reponse.php` | Méthodes `ok` et `erreur` |
| B | [ ] Adapter le gestionnaire `notFound` pour les routes `/api/*` | Erreur JSON |
| B | [ ] Adapter le gestionnaire `error` pour les routes `/api/*` | Erreur JSON |
| A | [ ] Retourner `404` pour un emprunt inexistant | Corps JSON |
| B | [ ] Retourner `404` pour une URL `/api/*` inconnue | Corps JSON |

Format imposé de la v1 :

```json
{"erreur":"livres : sélectionnez au moins un livre disponible"}
```

Tests :

```bash
curl -i http://localhost:8000/api/v1/emprunts/99999
curl -i http://localhost:8000/api/v1/inconnu
```

**Commit attendu :** `feat(api): réponses d'erreur JSON`

---

## Partie 4 — POST, PUT et DELETE

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Ajouter `POST /api/v1/emprunts` | `201` avec `Location` |
| A | [ ] Ajouter `PUT /api/v1/emprunts/@id` | `200`, `400` ou `404` |
| A | [ ] Ajouter `DELETE /api/v1/emprunts/@id` | `204` ou `404` |
| B | [ ] Lire le corps JSON brut | Rejet JSON invalide |
| B | [ ] Exclure les routes `/api/*` du CSRF HTML | POST API fonctionnel |
| A, B | [ ] Vérifier que les opérations modifient aussi les pages HTML | Liste web à jour |

Exemple de création :

```bash
curl -i -X POST http://localhost:8000/api/v1/emprunts \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"livres":[1,2]}'
```

**Commit attendu :** `feat(api): création, modification et annulation`

---

## Partie 5 — Validation commune

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Finaliser `Emprunt::valider()` | Tableau d'erreurs retourné |
| A | [ ] Appeler la validation dans `POST` | `400` |
| A | [ ] Appeler la validation dans `PUT` | `400` |
| B | [ ] Appeler la même méthode dans le formulaire web | Même règle côté web |
| A, B | [ ] Tester une création invalide | `400` + JSON |

**Commit attendu :** `feat(api): validation partagée`

---

## Partie 6 — Changement compatible ou cassant

| Responsable | Tâche |
|---|---|
| A | [ ] Ajouter `email` dans la réponse : justifier compatible/cassant |
| A | [ ] Renommer un champ : justifier compatible/cassant |
| B | [ ] Transformer un montant en objet : justifier compatible/cassant |
| B | [ ] Ajouter un paramètre facultatif : justifier compatible/cassant |
| A, B | [ ] Remplir les six lignes du fichier de suivi |

Ne créer aucune v2 avant la validation de cette partie.

---

## Partie 7 — Non-régression v1

| Responsable | Tâche | Vérification |
|---|---|---|
| B | [ ] Créer `tests/v1.sh` | Script exécutable |
| B | [ ] Tester la liste | Réponse enregistrée |
| B | [ ] Tester un élément | Réponse enregistrée |
| B | [ ] Tester un élément inexistant | `404` |
| A | [ ] Tester la création | `201` |
| A | [ ] Tester la validation | `400` |
| A | [ ] Tester la suppression | `204` |
| A, B | [ ] Comparer les réponses avec `diff` | Aucun changement non voulu |

**Règle :** exécuter `tests/v1.sh` avant et après chaque modification de la v2.

---

## Partie 7 — Création de la v2

| Responsable | Tâche | Vérification |
|---|---|---|
| A | [ ] Créer `app/api/v2/EmpruntControllerV2.php` | Contrôleur chargé |
| A | [ ] Créer `app/api/v2/EmpruntPresenterV2.php` | Format v2 conforme |
| B | [ ] Ajouter le groupe `/api/v2` dans les routes | Routes v2 accessibles |
| A | [ ] Envelopper la liste dans `data` | JSON conforme |
| A | [ ] Ajouter `meta.page`, `meta.limite`, `meta.total` | Pagination correcte |
| B | [ ] Ajouter `?page=` | Page limitée à une valeur positive |
| B | [ ] Ajouter `?limite=` | Maximum raisonnable, par exemple 100 |
| B | [ ] Ajouter `?statut=cours\|retard\|rendus` | Filtre appliqué |
| A | [ ] Présenter le client avec un objet JSON | Champs v2 |
| A | [ ] Présenter les livres dans une liste JSON | Champs v2 |
| A | [ ] Ajouter les erreurs détaillées de validation | Code `VALIDATION` |
| B | [ ] Créer `tests/v2.sh` | Script exécutable |

Exemple :

```bash
curl -s "http://localhost:8000/api/v2/emprunts?page=1&limite=5&statut=cours"
```

**Commit attendu :** `feat(api): version 2`

---

## Partie 8 — Dépréciation de la v1

| Responsable | Tâche | Vérification |
|---|---|---|
| B | [ ] Créer `app/api/DeprecationMiddleware.php` | Classe chargée |
| B | [ ] Appliquer le middleware uniquement au groupe v1 | En-têtes absents sur v2 |
| A | [ ] Vérifier `Deprecation: true` | Présent |
| A | [ ] Vérifier `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` | Présent |
| A | [ ] Vérifier le lien `rel="successor-version"` | Présent |
| B | [ ] Relancer les tests v1 | Corps inchangé |

**Commit attendu :** `feat(api): dépréciation de la v1`

---

## Partie 9 — Documentation

| Responsable | Tâche |
|---|---|
| B | [ ] Créer `docs/API.md` |
| B | [ ] Lister les routes v1 et v2 |
| B | [ ] Indiquer les verbes HTTP et les codes retournés |
| A | [ ] Ajouter un exemple `curl` pour chaque route |
| A | [ ] Ajouter une réponse exemple pour chaque route |
| A, B | [ ] Ajouter le tableau des différences v1/v2 |
| A, B | [ ] Ajouter les dates de dépréciation et de retrait |
| B | [ ] Ajouter une procédure de migration v1 vers v2 en cinq lignes maximum |

---

## Partie 10 — Facultatif

| Responsable | Proposition |
|---|---|
| A | [ ] Route `GET /api` présentant les versions |
| B | [ ] En-tête `X-API-Version` |
| A | [ ] Tests PHPUnit ou script plus complet |
| B | [ ] Documentation OpenAPI minimale |
| A, B | [ ] Affichage Swagger UI |

---

## Tableau de validation finale

| Critère | Responsable | Statut |
|---|---|---|
| Aucun SQL dans les contrôleurs API | A | [ ] |
| Aucun SQL dans les routes API | B | [ ] |
| Modèle partagé entre HTML et API | A | [ ] |
| Présentateur séparé v1 | A | [ ] |
| Présentateur séparé v2 | A | [ ] |
| Pagination v2 | B | [ ] |
| Filtre v2 | B | [ ] |
| Codes HTTP corrects | A | [ ] |
| Erreurs JSON | B | [ ] |
| En-têtes de dépréciation uniquement sur v1 | B | [ ] |
| `tests/v1.sh` réussi | A, B | [ ] |
| `tests/v2.sh` réussi | A, B | [ ] |
| Documentation utilisable seule | B | [ ] |
| Suivi rempli | A, B | [ ] |

---

## Historique Git conseillé

Personne A :

```text
refactor: extraction du modèle Emprunt
feat(api): validation partagée
feat(api): contrôleurs v1 et v2
feat(api): erreurs et opérations v1
```

Personne B :

```text
feat(api): routes v1
feat(api): réponses JSON et gestion des erreurs
feat(api): pagination et filtres v2
feat(api): dépréciation de la v1
docs(api): documentation des routes
test(api): scripts v1 et v2
```

## Livrables finaux

- [ ] Branche `etape-1-webservice`
- [ ] Tag `v0`
- [ ] Tag `v1.0-api`
- [ ] API v1 et v2 fonctionnelles
- [ ] `docs/API.md`
- [ ] `tests/v1.sh`
- [ ] `tests/v2.sh`
- [ ] Fichier de suivi rempli
- [ ] Commits avec des messages clairs
