# Suivi — TP Webservices REST avec versions

**Binôme** : Ianjara1019(ETU004011) - Ram-Bryan(ETU004175)
**Classe / promotion** : S5 P18
**Dépôt Git** : (https://github.com/Ram-Bryan/Bibli.git)

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé / estimé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 10 | `1f8628b` (`v0`) |
| 1 | Isoler le modèle | Fait | 35 | `bec47f2` |
| 2 | Première route API v1 | Fait | 5 | `986c112` |
| 3 | Codes HTTP et erreurs JSON | Fait | 15 | `07887e7` |
| 4 | POST, PUT, DELETE | Fait | 35 | `602a108` |
| 5 | Validation et format d'erreur v1 | Fait | 15 | `63e4554` |
| 6 | Pourquoi versionner (exercice) | Fait | 20 | `d35a6ad` |
| 7 | Version 2 | Fait | 10 | `5f5aea3` |
| 8 | Dépréciation de la v1 | Fait | 30 | `7ab7bfd` |
| 9 | Documentation | Fait | 10 | `85e3b30` |
| 10 | Facultatif | À faire |  | |


---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
curl -i http://127.0.0.1:8000/api/v1/emprunts
HTTP/1.1 200 OK
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 07:57:45 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=0b4f57350b14775d39d8c52f85b966d9; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 5107

[{"id":30,"client":"Hugo Durand","utilisateur":"Paul Jean","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-10 09:55:13","echeance":"2026-12-24"},{"id":27,"client":"Claire Martin","utilisateur":"Lucie Bernard","statut":"en_cours","nb_livres":1,"emprunte_le":"2026-12-10 09:55:13","echeance":"2026-12-24"},{"id":28,"client":"Adam Mercier","utilisateur":"Paul Jean","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-09 09:55:13","echeance":"2026-12-23"},{"id":33,"client":"Hugo Leroy","utilisateur":"Antoine Garnier","statut":"en_cours","nb_livres":1,"emprunte_le":"2026-12-08 09:55:13","echeance":"2026-12-22"},{"id":26,"client":"Ines Blanc","utilisateur":"Paul Jean","statut":"en_cours","nb_livres":1,"emprunte_le":"2026-12-08 09:55:13","echeance":"2026-12-22"},{"id":29,"client":"Ines Blanc","utilisateur":"Lucie Bernard","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-07 09:55:13","echeance":"2026-12-21"},{"id":32,"client":"Rose Colin","utilisateur":"Camille Rousseau","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-06 09:55:13","echeance":"2026-12-20"},{"id":25,"client":"Adam Mercier","utilisateur":"Lucie Bernard","statut":"en_cours","nb_livres":1,"emprunte_le":"2026-12-06 09:55:13","echeance":"2026-12-20"},{"id":34,"client":"Jade Henry","utilisateur":"Antoine Garnier","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-04 09:55:13","echeance":"2026-12-18"},{"id":24,"client":"Manon Roy","utilisateur":"Paul Jean","statut":"en_cours","nb_livres":2,"emprunte_le":"2026-12-04 09:55:13","echeance":"2026-12-18"},{"id":23,"client":"Jules Chevalier","utilisateur":"Lucie Bernard","statut":"en_cours","nb_livres":1,"emprunte_le":"2026-12-01 09:55:13","echeance":"2026-12-15"},{"id":31,"client":"Paul Guerin","utilisateur":"Camille Rousseau","statut":"rendu","nb_livres":1,"emprunte_le":"2026-11-26 09:55:13","echeance":null},{"id":22,"client":"Alice Fontaine","utilisateur":"Paul Jean","statut":"en_retard","nb_livres":2,"emprunte_le":"2026-11-26 09:55:13","echeance":"2026-12-10"},{"id":21,"client":"Lucas Lambert","utilisateur":"Lucie Bernard","statut":"en_retard","nb_livres":1,"emprunte_le":"2026-11-21 09:55:13","echeance":"2026-12-05"},{"id":20,"client":"Sarah Bonnet","utilisateur":"Paul Jean","statut":"en_retard","nb_livres":2,"emprunte_le":"2026-11-16 09:55:13","echeance":"2026-11-30"},{"id":19,"client":"Nathan Girard","utilisateur":"Lucie Bernard","statut":"en_retard","nb_livres":1,"emprunte_le":"2026-11-11 09:55:13","echeance":"2026-11-25"},{"id":18,"client":"Chloe Fournier","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-11-06 09:55:13","echeance":null},{"id":17,"client":"Louis Roux","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":1,"emprunte_le":"2026-11-01 09:55:13","echeance":null},{"id":16,"client":"Emma Lefevre","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-10-27 09:55:13","echeance":null},{"id":15,"client":"Jules Chevalier","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":1,"emprunte_le":"2026-10-22 09:55:13","echeance":null},{"id":14,"client":"Alice Fontaine","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-10-17 09:55:13","echeance":null},{"id":13,"client":"L\u00e9a Petit","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":2,"emprunte_le":"2026-10-12 09:55:13","echeance":null},{"id":12,"client":"Hugo Durand","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-10-07 09:55:13","echeance":null},{"id":11,"client":"Claire Martin","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":1,"emprunte_le":"2026-10-02 09:55:13","echeance":null},{"id":10,"client":"Lucas Lambert","utilisateur":"Paul Jean","statut":"rendu","nb_livres":2,"emprunte_le":"2026-09-27 09:55:13","echeance":null},{"id":9,"client":"Sarah Bonnet","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":1,"emprunte_le":"2026-09-22 09:55:13","echeance":null},{"id":8,"client":"Nathan Girard","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-09-17 09:55:13","echeance":null},{"id":7,"client":"Chloe Fournier","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":2,"emprunte_le":"2026-09-12 09:55:13","echeance":null},{"id":6,"client":"Louis Roux","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-09-07 09:55:13","echeance":null},{"id":5,"client":"Emma Lefevre","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":2,"emprunte_le":"2026-09-02 09:55:13","echeance":null},{"id":4,"client":"Tom Moreau","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-08-28 09:55:13","echeance":null},{"id":3,"client":"L\u00e9a Petit","utilisateur":"Lucie Bernard","statut":"rendu","nb_livres":1,"emprunte_le":"2026-08-23 09:55:13","echeance":null},{"id":2,"client":"Hugo Durand","utilisateur":"Paul Jean","statut":"rendu","nb_livres":2,"emprunte_le":"2026-08-18 09:55:13","echeance":null},{"id":1,"client":"Claire Martin","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-08-13 09:55:13","echeance":null}]
```

### Partie 3 — 404 JSON

```
curl -i http://127.0.0.1:8000/api/v1/emprunts/999
HTTP/1.1 404 Not Found
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 08:00:55 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=a470dbe1a664009b4b246afaa05b0569; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 32

{"erreur":"Emprunt introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
curl -i -X PUT http://127.0.0.1:8000/api/v1/emprunts/12   -H 'Content-Type: application/json'   -H 'Accept: application/json'   -b cookies.txt   -H 'X-CSRF-Token: <jeton-CSRF>'   -d '{"id_client":2,"retour_prevu_le":"2027-12-30"}'
HTTP/1.1 200 OK
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 08:38:10 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=78b37484932fcad632ce1cbde8bfc3c9; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8

curl -i DELETE http://127.0.0.1:8000/api/v1/emprunts/1
curl: (6) Could not resolve host: DELETE
HTTP/1.1 200 OK
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 08:13:03 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=a5309436cee589f073eac4b462e080d2; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 251

{"id":1,"client":"Claire Martin","utilisateur":"Paul Jean","statut":"rendu","nb_livres":1,"emprunte_le":"2026-08-13 09:55:13","echeance":null,"lignes":[{"id":1,"livre":"Les Miserables","retour_prevu_le":"2026-08-27","rendu_le":"2026-08-25 09:55:13"}]}
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://127.0.0.1:8000/api/v1/emprunts   -H 'Content-Type: application/json'   -H 'Accept: application/json'   -b cookies.txt   -H "X-CSRF-Token: $csrf"   -d '{"id_client":1,"livres":[3,5]}'
HTTP/1.1 400 Bad Request
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 09:18:42 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 80

{"erreur":"livres : Un ou plusieurs livres sont introuvables ou indisponibles."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
curl -i -b cookies.txt   'http://127.0.0.1:8000/api/v2/emprunts?page=1&limite=5&statut=en_cours'
HTTP/1.1 200 OK
Host: 127.0.0.1:8000
Date: Tue, 15 Dec 2026 10:10:53 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 964

{"data":[{"id":30,"client":{"id":2,"nom":"Durand","prenom":"Hugo"},"utilisateur":"Paul Jean","statut":"en_cours","nb_livres":2,"date_emprunt":"2026-12-10 09:55:13","echeance":"2026-12-24"},{"id":27,"client":{"id":1,"nom":"Martin","prenom":"Claire"},"utilisateur":"Lucie Bernard","statut":"en_cours","nb_livres":1,"date_emprunt":"2026-12-10 09:55:13","echeance":"2026-12-24"},{"id":28,"client":{"id":14,"nom":"Mercier","prenom":"Adam"},"utilisateur":"Paul Jean","statut":"en_cours","nb_livres":2,"date_emprunt":"2026-12-09 09:55:13","echeance":"2026-12-23"},{"id":33,"client":{"id":18,"nom":"Leroy","prenom":"Hugo"},"utilisateur":"Antoine Garnier","statut":"en_cours","nb_livres":1,"date_emprunt":"2026-12-08 09:55:13","echeance":"2026-12-22"},{"id":26,"client":{"id":15,"nom":"Blanc","prenom":"Ines"},"utilisateur":"Paul Jean","statut":"en_cours","nb_livres":1,"date_emprunt":"2026-12-08 09:55:13","echeance":"2026-12-22"}],"meta":{"page":1,"limite":5,"total":11}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
curl -i -b cookies.txt 'http://127.0.0.1:8000/api/v1/emprunts'
HTTP/1.1 401 Unauthorized
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

{"erreur":"Authentification requise"}
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `echeance` à un emprunt | Compatible | Les clients qui ignorent les champs inconnus continuent de lire les autres propriétés. |
| 2 | Renommer `emprunte_le` en `date_emprunt` | Cassant | Les clients qui lisent `emprunte_le` ne trouveront plus cette propriété. |
| 3 | Remplacer `client: "Claire Martin"` par `client: { "id": 1, "nom": "Martin", "prenom": "Claire" }` | Cassant | La valeur de `client` passe d'une chaîne à un objet et casse les clients qui attendent une chaîne. |
| 4 | Ajouter le paramètre facultatif `?statut=en_cours` | Compatible | Les appels existants sans ce paramètre conservent leur comportement. |
| 5 | Entourer la liste des emprunts d'un objet `{ "data": [...], "meta": {...} }` | Cassant | Les clients qui attendent directement un tableau ne peuvent plus lire la réponse comme avant. |
| 6 | Renvoyer 404 au lieu de `[]` quand la liste des emprunts est vide | Cassant | Les clients qui attendent une liste JSON reçoivent désormais une erreur HTTP à la place. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]`, qui est un tableau JSON valide. Contrairement à `/emprunts`, qui affiche une page HTML mise en forme par une vue, l'API renvoie des données JSON structurées.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions réutilisent les mêmes méthodes du modèle `Emprunt` (`lister`, `compter` et `trouver`). Seuls les présentateurs changent la forme des données renvoyées.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La règle métier se modifie dans `Emprunt::valider`, dans `app/models/Emprunt.php`. Les contrôleurs v1 et v2 appellent déjà cette méthode : un seul fichier porte donc la règle, même s'il faut ajouter ou adapter des tests.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=` aurait pu être ajouté à la v1 sans changer les appels existants. On le réserve à la v2 pour garder le contrat v1 stable et regrouper les nouvelles évolutions dans une version distincte.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | |
| Un élément | Oui | |
| Élément inexistant (404) | Oui | |
| Création | Oui | |
| Validation (400) | Oui | |
| Suppression | Oui | |

> Vérification faite avec `bash tests/v1.sh` après l’intégration de P7-A : les sept cas passent contre les références v1. À rejouer après la fin de P7-B pour confirmer la non-régression sur la v2 complète.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | La requête vers `/api/v1/emprunts` renvoyait une page 404 HTML d'Apache au lieu d'atteindre l'application. | Lancer le serveur intégré depuis la racine du projet avec `php -S 127.0.0.1:8000 -t public public/router.php`. |
| 4 | Le POST renvoyait 403 avec un jeton CSRF fictif, puis 401 après récupération d'un jeton. | Utiliser le jeton et le cookie de la même session; le 401 indique qu'il faut aussi se connecter avec un compte vérifié et récupérer un nouveau jeton après connexion. |
| Tests v1 | Le test DELETE renvoyait 405 parce que le script réutilisait un chemin vide après le test de validation. | Conserver le chemin `Location` de l'emprunt créé avant les appels suivants; les sept tests de référence passent ensuite. |
| 7 | La liste v2 renvoyait `200` avec `Content-Type: text/html` au lieu du JSON attendu. | Le contrôleur appelle `EmpruntPresenterV2`, qui reste à créer/intégrer dans P7-B; le test de succès v2 est donc en attente. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1–2 | Copilot | Aide à isoler le modèle emprunt et à créer les routes et réponses GET v1. | Adaptée au modèle et aux conventions du projet. | Lecture du code, `php -l`, test du modèle sur une copie de la base. |
| 3–5 | Copilot | Aide au diagnostic des réponses HTTP/CSRF et à la préparation des tests curl de validation. | Adaptée; les commandes ont été ajustées selon les réponses réellement reçues. | Essais curl : réponses 401, 403 et 400 observées. |
| Tests de référence v1 et v2 | Copilot | Création du script de tests v1 et v2, des fonctions de base et des réponses de référence. | Adaptée au projet; une erreur de chemin dans le test DELETE a été corrigée. | `bash tests/v1.sh` : 7 cas réussis sur une base temporaire recréée, puis comparés aux références JSON. |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

La première commande proposée pour récupérer le jeton CSRF depuis `/profil` ne vérifiait pas que la session était authentifiée. Un jeton pouvait être obtenu sur une page de connexion sans utilisateur connecté; le POST renvoyait alors 401. Il a fallu distinguer la validation CSRF de l'authentification, puis réutiliser le cookie d'une session connectée et récupérer un nouveau jeton.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Ianjara (ETU004011) | Extraction du modèle `Emprunt`, routes et contrôleurs v1, contrôleur/présentateur v2 et documentation de l'API. | Lancement de `tests/v2.sh` après les changements v2 de Bryan; la première requête a renvoyé `401 NON_AUTHENTIFIE`, donc la validation reste à refaire avec une session authentifiée. |
| Ram-Bryan (ETU004175) | Réponses d'erreur JSON, validation partagée, évolution v2 et scripts/références de tests. | Vérification de la suite de référence v1 : les sept cas passent. |

---

## 9. Bilan

**Trois notions retenues :**

1. Une évolution additive, comme un filtre facultatif, peut préserver la compatibilité; changer le type ou le nom d'un champ peut casser les clients existants et justifier une nouvelle version.
2. Le modèle porte les règles métier et l'accès aux données, tandis que des présentateurs distincts permettent à v1 et v2 de garder des formats différents sans dupliquer le SQL.
3. La pagination doit indiquer les éléments de la page et les métadonnées nécessaires, comme le numéro de page, la limite et le total.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Fiabiliser et documenter la préparation d'une session authentifiée pour les tests v2, puis exécuter toute la suite de non-régression avec cette session afin de valider les réponses de bout en bout.


