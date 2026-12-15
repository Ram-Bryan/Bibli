# API Bibli

> Les routes v1 et v2 ainsi que les en-têtes de dépréciation de la v1 sont implémentés. La connexion dédiée `POST /api/session` n'est pas disponible : utilisez une session ouverte via le formulaire web. Le script `tests/v2.sh` doit être exécuté avec un cookie authentifié; le dernier essai avec un cookie non authentifié a renvoyé `401`.

## Démarrage et session

Depuis la racine du projet, lancer le serveur local :

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

La base de l’API est `http://127.0.0.1:8000`. Les endpoints emprunts nécessitent une session web connectée et une adresse e-mail vérifiée. La route `POST /api/session` n’étant pas encore implémentée, connectez-vous via le formulaire web et conservez le cookie de session dans `cookies.txt`.

Les appels `POST` doivent envoyer le jeton CSRF de cette même session dans `X-CSRF-Token`. Pour les exemples ci-dessous, récupérez-le depuis une page authentifiée :

```bash
API=http://127.0.0.1:8000
COOKIE=./cookies.txt
CSRF=$(curl -fsS -b "$COOKIE" "$API/profil" \
  | grep -oP 'name="_csrf" value="\K[^"]+' | head -n1)
```

Le filtre CSRF actuel couvre `POST`; son extension à toutes les méthodes qui modifient des données est encore à faire. Ne déployez pas l’API sur un réseau public avant l’achèvement et le test de la sécurité prévue.

## Ressource emprunts

Un emprunt regroupe un client, un membre du personnel et une ou plusieurs lignes de livres. Son statut est calculé à partir des échéances et des retours :

- `rendu` : toutes les lignes sont rendues ;
- `en_retard` : au moins une ligne non rendue a une échéance passée ;
- `en_cours` : sinon.

Le statut `annule` est conservé dans l’historique; l’emprunt annulé n’existe plus et sa lecture renvoie `404`.

## Version 1

La v1 est le contrat de compatibilité : ses réponses ne doivent pas changer.

| Méthode et route | Description | Rôle minimum | Succès |
|---|---|---|---|
| `GET /api/v1/emprunts` | Liste tous les emprunts | utilisateur | `200`, tableau JSON |
| `GET /api/v1/emprunts/{id}` | Lit un emprunt et ses lignes | utilisateur | `200`, objet JSON |
| `POST /api/v1/emprunts` | Crée un emprunt | utilisateur | `201`, `Location` et objet créé |
| `PUT /api/v1/emprunts/{id}` | Modifie le client et l’échéance des lignes non rendues | gestionnaire | `200`, objet modifié |
| `DELETE /api/v1/emprunts/{id}` | Annule un emprunt | gestionnaire | `204`, sans corps |

Une erreur v1 a la forme `{ "erreur": "message" }`. Les principaux codes sont `400` (requête ou validation), `401` (session absente), `403` (rôle insuffisant ou adresse non vérifiée), `404` (emprunt absent) et `409` (conflit d’état ou livre déjà emprunté).

### Exemples v1

Liste :

```bash
curl -i -b "$COOKIE" "$API/api/v1/emprunts"
```

Réponse (forme abrégée) :

```json
[
  {
    "id": 3,
    "client": "Léa Petit",
    "utilisateur": "Lucie Bernard",
    "statut": "en_retard",
    "nb_livres": 2,
    "emprunte_le": "2026-11-20 10:00:00",
    "echeance": "2026-12-04"
  }
]
```

Détail :

```bash
curl -i -b "$COOKIE" "$API/api/v1/emprunts/3"
```

Le détail ajoute `lignes`, avec le titre du livre sous forme de chaîne :

```json
{
  "id": 3,
  "client": "Léa Petit",
  "utilisateur": "Lucie Bernard",
  "statut": "en_retard",
  "nb_livres": 1,
  "emprunte_le": "2026-11-20 10:00:00",
  "echeance": "2026-12-04",
  "lignes": [
    {
      "id": 3,
      "livre": "Harry Potter",
      "retour_prevu_le": "2026-12-04",
      "rendu_le": null
    }
  ]
}
```

Création — utiliser un client existant et des livres disponibles; cet appel modifie la base :

```bash
curl -i -b "$COOKIE" \
  -H "X-CSRF-Token: $CSRF" \
  -H 'Content-Type: application/json' \
  -d '{"id_client":1,"livres":[3,5]}' \
  "$API/api/v1/emprunts"
```

Corps `POST` : `{"id_client":1,"livres":[3,5]}`. Une création réussie renvoie `201` et `Location: /api/v1/emprunts/{id}`.

Modification — utiliser un emprunt modifiable et une échéance future; cet appel modifie la base :

```bash
curl -i -X PUT -b "$COOKIE" \
  -H "X-CSRF-Token: $CSRF" \
  -H 'Content-Type: application/json' \
  -d '{"id_client":2,"retour_prevu_le":"2026-12-30"}' \
  "$API/api/v1/emprunts/12"
```

Annulation — action destructive, à tester uniquement sur des données de développement :

```bash
curl -i -X DELETE -b "$COOKIE" \
  -H "X-CSRF-Token: $CSRF" \
  "$API/api/v1/emprunts/12"
```

## Version 2

La v2 conserve les mêmes routes et corps d’écriture que la v1, mais fait évoluer les réponses. Les exemples ci-dessous correspondent aux présentateurs v2 intégrés. Pour valider les tests automatisés, utilisez un cookie de session authentifiée et vérifiée.

| Méthode et route | Description | Rôle minimum | Succès |
|---|---|---|---|
| `GET /api/v2/emprunts?page=1&limite=10&statut=en_cours` | Liste paginée et filtrée | utilisateur | `200`, enveloppe `data`/`meta` |
| `GET /api/v2/emprunts/{id}` | Lit un emprunt et ses lignes | utilisateur | `200`, objet JSON v2 |
| `POST /api/v2/emprunts` | Crée un emprunt | utilisateur | `201`, `Location` et objet créé |
| `PUT /api/v2/emprunts/{id}` | Modifie un emprunt | gestionnaire | `200`, objet modifié |
| `DELETE /api/v2/emprunts/{id}` | Annule un emprunt | gestionnaire | `204`, sans corps |

Paramètres de liste :

- `page` : entier positif, `1` par défaut ;
- `limite` : entier entre 1 et 100, `10` par défaut ;
- `statut` : `en_cours`, `en_retard` ou `rendu`; une valeur inconnue renvoie `400`.

Exemple de liste v2 :

```bash
curl -i -b "$COOKIE" \
  "$API/api/v2/emprunts?page=1&limite=5&statut=en_retard"
```

Exemple de réponse :

```json
{
  "data": [
    {
      "id": 3,
      "client": {"id": 3, "nom": "Petit", "prenom": "Léa"},
      "utilisateur": "Lucie Bernard",
      "statut": "en_retard",
      "nb_livres": 2,
      "date_emprunt": "2026-11-20 10:00:00",
      "echeance": "2026-12-04"
    }
  ],
  "meta": {"page": 1, "limite": 5, "total": 1}
}
```

Le détail v2 structure aussi les livres des lignes :

```json
{
  "id": 3,
  "client": {"id": 3, "nom": "Petit", "prenom": "Léa"},
  "utilisateur": "Lucie Bernard",
  "statut": "en_retard",
  "nb_livres": 1,
  "date_emprunt": "2026-11-20 10:00:00",
  "echeance": "2026-12-04",
  "lignes": [
    {
      "id": 3,
      "livre": {"id": 4, "titre": "Harry Potter"},
      "retour_prevu_le": "2026-12-04",
      "rendu_le": null
    }
  ]
}
```

Les corps de `POST` et `PUT` sont identiques à ceux de la v1. Exemple de validation invalide :

```bash
curl -i -b "$COOKIE" \
  -H "X-CSRF-Token: $CSRF" \
  -H 'Content-Type: application/json' \
  -d '{"id_client":999999,"livres":[]}' \
  "$API/api/v2/emprunts"
```

Forme d’erreur v2 :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données de l’emprunt sont invalides.",
    "champs": {
      "id_client": "Le client est introuvable ou supprimé."
    }
  }
}
```

## Différences et migration

| Élément | v1 | v2 |
|---|---|---|
| Liste | Tableau JSON | `{ "data": [...], "meta": {...} }` |
| Date d’emprunt | `emprunte_le` | `date_emprunt` |
| Client | Chaîne `"Léa Petit"` | Objet `{ "id", "nom", "prenom" }` |
| Livre dans une ligne | Chaîne | Objet `{ "id", "titre" }` |
| Pagination et filtre | Aucun | `page`, `limite`, `statut` |
| Erreurs | `erreur` sous forme de chaîne | `erreur` avec `code`, `message`, `champs` |

Conseil de migration :

1. Faites accepter à votre client les réponses v1 et v2 pendant la transition.
2. Adaptez la lecture de la liste à `data` et `meta`.
3. Remplacez les accès à `emprunte_le` par `date_emprunt`.
4. Adaptez le traitement de `client` et `livre` aux objets.
5. Testez les erreurs structurées, puis basculez les appels vers `/api/v2`.

## Dépréciation de la v1

La v1 est dépréciée. Le middleware ajoute ces en-têtes aux réponses des routes `/api/v1`, y compris aux réponses d'erreur :

```text
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

La date de fin de support annoncée est le 30 juin 2027.

Vérification :

```bash
curl -i -b "$COOKIE" "$API/api/v1/emprunts"
```

Avec un cookie authentifié, la route renvoie `200` et les trois en-têtes ci-dessus. Avec un cookie expiré ou non authentifié, elle renvoie `401`, mais les en-têtes de dépréciation restent présents.
