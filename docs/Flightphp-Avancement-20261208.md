# Suivi d'avancement du binôme : bibliothèque (niveaux 2 et 3)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage est déclaré dans la section « Usage de l'IA ». Le binôme doit relire, comprendre, tester et pouvoir expliquer les modifications générées.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Ianjara1019 |
| ETU 1 (numéro étudiant du membre 1) | 4011 |
| Membre 2 (user git) | Ram-Bryan |
| ETU 2 (numéro étudiant du membre 2) | 4175 |
| Contexte choisi (gargote, papeterie, autre) | Bibliothèque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/Ram-Bryan/Bibli.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion implémentées (mots de passe hachés)
- [x] Les rôles et la protection des routes sont implémentés côté serveur
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite et les données de démonstration sont fournies dans `database/schema.sql` et `database/seed.sql`
- [x] Le `README` décrit l'installation SQLite, le lancement, la configuration et les comptes de démonstration

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Les parcours de sécurité restent à tester et consigner. La route de développement `/dev/connexion/@id` existe encore et devra être supprimée en F1.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Livres et catégories | Terminé | 2026-12-08 |
| 2 | Emprunts et lignes d'emprunt | Terminé | 2026-12-08 |
| 3 | Tri, recherche et filtres | En cours | — |
| 4 | Formulaires complets | Terminé | 2026-12-08 |
| 5 | Suppression logique et définitive | Terminé | 2026-12-08 |
| 6 | Tableau de bord | Terminé | 2026-12-08 |
| 7 | Profil et paramètres | Terminé | 2026-12-08 |
| 8 | Navigation et retours à l'utilisateur | En cours | - |
| 9 | Design finalisé | En cours | - |
| 10 | Jalon final et démonstration | En cours | - |

---

## Étape 1 : Livres et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `auteur`, `categorie` et `livre` ajoutées au schéma | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Liste des livres avec leur catégorie | [x] | 2026-12-08 | ETU 1 |
| Détail d'un livre | [x] | 2026-12-08 | ETU 1 |
| Création et modification d'un livre (titre, auteur, catégorie, ISBN, année, description) | [x] | 2026-12-08 | ETU 1 |
| Droits : lecture du catalogue, écriture pour le gestionnaire et l'admin | [x] | 2026-12-08 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur les champs) :** Le livre référence un auteur et une catégorie par clés étrangères; l'ISBN est unique lorsqu'il est renseigné. Auteurs et catégories existants sont réutilisés sans tenir compte de la casse. Les livres utilisent `supprime_le` pour la suppression logique.

---

## Étape 2 : Emprunts et lignes d'emprunt

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `emprunt` et `emprunt_fille` ajoutées au schéma | [x] | 2026-12-07 | ETU 1, ETU 2 |
| Création d'un emprunt avec plusieurs livres disponibles | [x] | 2026-12-08 | ETU 2, ETU 1 |
| Échéance prévue enregistrée dans chaque ligne d'emprunt | [x] | 2026-12-07 | ETU 2 |
| État de chaque ligne calculé à partir des dates de retour et d'échéance | [x] | 2026-12-07 | ETU 2 |
| Statuts (en cours, en retard, rendu) et enregistrement du retour | [x] | 2026-12-07 | ETU 2 |
| Liste et détail d'un emprunt avec le client et les lignes | [x] | 2026-12-08 | ETU 2, ETU 1 |
| Accès aux emprunts réservé aux utilisateurs connectés | [x] | 2026-12-07 | ETU 2 |
| Annulation d'un emprunt sans retour ni retard | [x] | 2026-12-08 | ETU 1 |

**Explication en 3 lignes : comment l'échéance d'un emprunt est calculée et où elle est conservée :**

À la création, le serveur lit la durée du prêt définie dans les paramètres.
Il calcule l'échéance à partir de la date du jour et l'enregistre dans `emprunt_fille.retour_prevu_le` pour chaque livre.
Au retour, `rendu_le` est renseigné; sans retour après l'échéance, la ligne est affichée en retard.

**Test réalisé pour vérifier la règle des droits et résultat :** Les rôles sont vérifiés dans les contrôleurs, mais un test manuel documenté avec un compte insuffisamment autorisé reste à réaliser (voir F3).

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-08 | ETU 2, ETU 1 |
| Recherche textuelle différée sans rechargement complet (400 ms) | [x] | 2026-12-08 | ETU 1 |
| Filtres (état du prêt, catégorie, disponibilité et corbeille) | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-07 | ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie les filtres en paramètres GET dans l'URL.
Le contrôleur valide ces paramètres puis les transmet au modèle.
Le modèle applique recherche, filtres et tri dans la requête SQL avant la pagination.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non mesuré; à réaliser et consigner.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné sur tous les formulaires
- [x] Saisie conservée après une erreur sur tous les formulaires
- [x] Protection contre le double envoi vérifiée sur tous les formulaires
- [x] Validation côté serveur présente pour les formulaires principaux
- [x] Règles principales de validation listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom, prénom, e-mail valide et unique; mot de passe conforme à la règle actuelle du projet | Erreur de champ ou message générique de vérification |
| Client | Nom et prénom obligatoires; e-mail valide et unique s'il est renseigné | Erreur affichée sous le champ |
| Livre | Titre obligatoire; auteur et catégorie existants ou nouveaux valides; ISBN unique; année valide | Erreur affichée sous le champ |
| Emprunt | Client actif obligatoire; au moins un livre disponible; limite de prêts vérifiée côté serveur | Message général après refus |
| Profil | E-mail valide et unique; mot de passe actuel demandé pour changer l'e-mail ou le mot de passe | Erreur affichée sous le champ |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `supprime_le` présent sur les comptes, les clients et les livres concernés
- [x] La suppression normale marque `supprime_le` au lieu d'effacer la ligne
- [x] Les listes actives excluent les lignes supprimées; la corbeille permet de les retrouver
- [x] Suppression définitive réservée à l'admin pour les comptes et au gestionnaire/admin pour les livres et clients
- [x] Règle appliquée aux données liées : la purge est refusée si l'élément est référencé par l'historique des emprunts

**Règle choisie pour les données liées et justification :** Les éléments supprimés restent restaurables dans la corbeille. La suppression définitive est bloquée dès qu'un compte, client ou livre est nécessaire à l'historique des emprunts; les clés étrangères protègent aussi les références restantes.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Retards du jour et derniers emprunts pour l'utilisateur | [x] | 2026-12-07 | ETU 2 |
| Livres totaux, disponibles, empruntés et en retard | [x] | 2026-12-07 | ETU 2 |
| Nombre de clients et emprunts de la période | [x] | 2026-12-07 | ETU 2 |
| Choix de la période (7 ou 30 jours) | [x] | 2026-12-07 | ETU 2 |
| Graphique en barres des emprunts par jour | [x] | 2026-12-07 | ETU 2 |
| Date et heure de calcul affichées pour les indicateurs | [x] | 2026-12-08 | ETU 1 |
| Totaux comparés manuellement à ceux des listes | [x] | 2026-12-08 | ETU 2 |

**Type de graphique choisi et justification :** Graphique en barres Chart.js pour comparer les emprunts par jour sur la période choisie.

**Requête SQL principale du tableau de bord (à coller) :** Les indicateurs sont calculés par plusieurs méthodes de modèle. La requête des statuts du catalogue est :

```sql
SELECT COUNT(*) AS total,
       SUM(CASE WHEN statut = 'disponible' THEN 1 ELSE 0 END) AS disponibles,
       SUM(CASE WHEN statut = 'emprunte' THEN 1 ELSE 0 END) AS empruntes,
       SUM(CASE WHEN statut = 'en_retard' THEN 1 ELSE 0 END) AS retards
FROM v_livre_statut
WHERE supprime_le IS NULL;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom, prénom, langue et e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté par le formulaire de profil
- [x] Page Paramètres, réservée à l'admin, pour régler les prêts et le blocage de connexion
- [x] Test manuel réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Le rôle ne peut pas être modifié depuis le profil; le formulaire ne propose pas de champ rôle et le contrôleur n'accepte pas de valeur de rôle. Test manuel réalisé par le binôme.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement vérifiés sans perte de contexte
- [x] Messages de succès et d'erreur présents après les actions principales
- [x] Indicateur de chargement et désactivation du bouton après envoi
- [x] État « liste vide » avec consigne présent
- [x] Aucune trace technique affichée hors mode debug
- [x] Messages accompagnés d'un texte et d'une icône

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Test effectué le 11 décembre 2026 sur les listes des livres, clients, emprunts et comptes. Pour chaque liste, des filtres ont été appliqués, puis une fiche a été ouverte avant d'utiliser le bouton « retour » du navigateur. La liste retrouve les filtres, le tri et la page lorsque ceux-ci sont présents. Après rafraîchissement de la page, les paramètres restent visibles dans l'adresse, les champs restent sélectionnés et les résultats correspondent aux filtres.

---

## Étape 9 : Design finalisé

- [x] Charte (logo, bordeaux `#600125`, tons clairs, ton des messages) documentée
- [x] Composants cohérents (boutons, champs, tableaux et messages)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [ ] Affichage correct sur téléphone vérifié manuellement
- [x] Parcours de prêt testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :** On a teste sur https://app.contrast-finder.org/?lang=fr le contraste des textes en titre et en moyenne on a trouve un rapport de contraste de 16.34:1. Donc c'est conforme AA et AAA. 

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `database/schema.sql` contient le schéma et `database/seed.sql` les données de démonstration
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche sourcée ajoutée (`docs/recherche.md`); le tableau des droits reste à recopier pour C3
- [x] Journal d'audit réservé à l'admin, avec filtres et pagination

**Scénario de démonstration réalisé sans erreur :** Réalisé par le binôme; les étapes cochées ci-dessous ont été effectuées.

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer un emprunt de deux livres pour ce client
- [x] Filtrer et trier la liste des emprunts, puis ouvrir le détail d'un emprunt
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et comparer les totaux aux listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit sur `dev` :** [`7fc11702f0e2bda844259e7075e8bc9227758b9c`](https://github.com/Ram-Bryan/Bibli/commit/7fc11702f0e2bda844259e7075e8bc9227758b9c) — `Merge branch 'configuration' into dev` (8 décembre 2026). Ce merge intègre la page Paramètres; le journal a été intégré juste avant.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Recherche documentaire | Codex / OpenAI | Rédiger la note de recherche sur sécurité, pagination, accessibilité et choix de l'application | Sources consultées et textes relus; relecture complète par les deux membres à confirmer | La règle de mot de passe du projet est conservée et signalée comme point à revoir |
| Emprunts, tableau de bord et historique | Codex / OpenAI | Compléter B4, B5, B7 et B8, puis mettre à jour le TODO | Lecture des contrôleurs, modèles, vues et diff; `git diff --check` sans erreur. Pas de test navigateur lancé dans cette séance | Recherche client, tri, requête jointe, date de calcul et historique ont été ajoutés; historique nominatif limité aux utilisateurs connectés |
| Annulation, paramètres et journal | Codex / OpenAI | Ajouter l'annulation sécurisée d'un emprunt, une page de paramètres admin et le journal d'audit | Changements relus et commits `4756a71`, `8647676` et `aa3ebca` retrouvés dans l'historique; les tests manuels de ces ajouts restent à consigner | Annulation bloquée si un livre a été rendu ou est en retard; réglages modifiables par l'admin; journal d'audit accessible à l'admin |
| Débogage et conception | Codex / OpenAI | Expliquer les erreurs SQL et proposer des corrections de schéma et de vues | Erreurs « no such column » signalées par le binôme; comparaison du code avec `database/schema.sql` et `database/seed.sql` | Le schéma et les données de démonstration sont maintenant séparés dans deux fichiers SQL |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** Une première approche privilégiait les migrations pour corriger le schéma. Les erreurs SQL constatées (`statut`, `id_livre`) ont conduit à comparer le code et les scripts de création de la base, puis à corriger le schéma prévu pour une installation neuve.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :** Une requête du navigateur arrive dans `public/index.php`; Flight la dirige vers une route. Le contrôleur contrôle le rôle et les données, le modèle parle à SQLite, puis la vue renvoie la page HTML.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | Non consignée | Socle Flight, schéma SQLite, maquettes, authentification, clients, emprunts initiaux et tableau de bord | Vérifications fonctionnelles et documentation | Premiers écarts entre la base locale et le schéma SQL |
| 2026-12-08 | Non consignée | Livres, profil, paramètres, mot de passe oublié, corbeilles, journal d'audit, annulation d'emprunt, note de recherche, filtres et tri, tableau de bord, historique livre, README et scénario de démonstration | Diagramme de données, tableau des droits dans la note, tests de sécurité restants, retour arrière/rafraîchissement, contraste, affichage mobile et test externe | Les mesures d'accessibilité et plusieurs vérifications manuelles restent à consigner |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 4011, Ianjara) | Organisation et outillage, authentification et rôles, comptes, livres et profil, mot de passe oublié, corbeilles livres/comptes, intégration et compléments B4/B5/B7/B8. |
| Membre 2 (ETU 4175, Bryan) | Squelette initial, maquettes et styles, gestion des clients, emprunts et tableau de bord; contributions aux filtres de livres et au suivi des emprunts. |

---

## Bilan du binôme

**Points réussis :** Les principales fonctions d'une bibliothèque (comptes, clients, livres, emprunts, profil, paramètres, journal d'audit, corbeilles et tableau de bord) sont présentes dans une application Flight/SQLite. Le schéma et les données de démonstration sont fournis dans `database/schema.sql` et `database/seed.sql`.

**Difficultés principales du projet :** Des bases locales plus anciennes ont provoqué des erreurs de colonnes; pour une installation neuve, il faut appliquer `database/schema.sql`, puis `database/seed.sql`. Le lien de réinitialisation est écrit dans `data/emails.log`, sans envoi réel.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Le navigateur envoie une requête à Flight; la route appelle le contrôleur, qui vérifie les données et les droits. Le modèle interroge SQLite avec PDO, puis la vue affiche le résultat. Les formulaires POST utilisent un jeton CSRF.

**Points à reprendre avec l'enseignant :** Confirmer le format attendu du diagramme de données et des scripts SQL séparés (`schema.sql` et `seed.sql`), puis présenter le scénario de démonstration et les tests de sécurité encore à faire.
