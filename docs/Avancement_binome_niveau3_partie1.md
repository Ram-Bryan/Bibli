# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Ianjara1019 |
| ETU 1 (numéro étudiant du membre 1) | 4011 |
| Membre 2 (user git) | Ram-Bryan |
| ETU 2 (numéro étudiant du membre 2) | 4175 |
| Contexte choisi (gargote, papeterie, autre) | bibliotheque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/Ram-Bryan/Bibli.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Plusieurs vérifications de sécurité, d’affichage mobile et d’accessibilité restent à réaliser et à consigner.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-11 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-11 |
| 4 | Historique des changements de statut des emprunts | Terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | À faire | — |
| 6 | Jalon de la partie 1 | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-08 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-08 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-08 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-08 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-08 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 2026-12-08 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : Une heure, pour limiter la période durant laquelle un lien volé reste utilisable.
- Jeton stocké en clair ou haché, avec la raison : Seul le hash SHA-256 est stocké; une fuite de la base ne révèle pas directement le jeton utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Envoi simulé dans `data/emails.log`; aucun e-mail réel n'est envoyé.
- Limite par défaut : 3 demandes par adresse e-mail sur 15 minutes; ces deux valeurs sont réglables par l'administrateur. Toutes les adresses limitées reçoivent le même message d'attente.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

L'expiration limite dans le temps la possibilité d'utiliser un lien intercepté.
L'usage unique empêche de réutiliser le même lien après une réinitialisation réussie.
Le serveur vérifie le jeton à l'affichage puis de nouveau à l'enregistrement du mot de passe.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-11 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-11 | ETU 2 |
| Renvoi possible du lien | [x] | 2026-12-11 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié ne reçoit pas de session d’accès au back-office : après une tentative de connexion, il est dirigé vers la page « Vérifiez votre adresse e-mail ». Il peut consulter cette page et demander un nouveau lien; l’émission initiale et les renvois sont limités à trois liens par compte et par heure au total. Le jeton, valable 24 heures, est à usage unique et seul son hash est conservé. En développement, le lien est écrit dans `data/emails.log`; un envoi réel reste à configurer.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `journal` ajoutée au schéma | [x] | 2026-12-11 | ETU 1 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-08 | ETU 1, ETU 2 |
| Changements de rôle enregistrés | [x] | 2026-12-08 | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-08 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-08 | ETU 1, ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Création, modification, suppression, restauration et suppression définitive des livres, clients et comptes | Tracer les changements apportés aux données principales. |
| Changement de rôle | Suivre les modifications de droits. |
| Connexion et déconnexion réussies | Suivre les accès au backoffice. |
| Création d’emprunt et retour | Garder une trace des opérations de prêt. |
| Échecs de connexion | Suivre les refus d’authentification; aucune donnée de mot de passe ou d’e-mail n’est écrite dans `journal`. |
| Annulation d'emprunt | Tracer l’annulation réussie d’un emprunt. |

Les actions sont écrites dans la table `journal` et affichées sur `/admin/journal`. Les tentatives détaillées restent également dans `tentative_connexion`.

---

## Étape 4 : Historique des changements de statut des emprunts

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (emprunt, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | ETU 1 |
| Affichage chronologique dans le détail d'un emprunt | [x] | 2026-12-11 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-08 | ETU 1, ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| En cours | En retard si l’échéance est dépassée; rendu lorsque le retour est enregistré | Le retard est calculé automatiquement; le retour est réservé au personnel connecté |
| En retard | Rendu lorsque le retour est enregistré | Personnel connecté; annulation refusée |
| Rendu | Aucun changement | État final |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | À tester; pas de résultat manuel consigné |
| Jeton de réinitialisation déjà utilisé | Refusé | À tester; pas de résultat manuel consigné |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | À tester; pas de résultat manuel consigné |
| Plusieurs demandes rapprochées | Limite appliquée | À tester; le code applique la limite configurée par adresse e-mail |
| Accès au journal avec un compte non administrateur | Refus (403) | À tester; accès administrateur requis dans le contrôleur |
| Changement de statut non autorisé par un utilisateur | Refus | À tester; les règles de retour et d’annulation sont contrôlées côté serveur |

**Autres tests réalisés :** Aucun résultat de test propre à cette partie n’est encore consigné dans ce document.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** [`816f5eda12a2301c63f732160af1492b1ea68604`](https://github.com/Ram-Bryan/Bibli/commit/816f5eda12a2301c63f732160af1492b1ea68604) — `refactor: factoriser les actions des corbeilles` (11 décembre 2026).

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Suivi de la partie 1 | Codex / OpenAI | Compléter le fichier d’avancement du projet | Relecture du document; aucun test applicatif lancé | Éléments réalisés renseignés; points non terminés laissés à faire |
| Étapes 1, 3 et 4 | Codex / OpenAI | Appui ponctuel sur la limitation des demandes, le journal et l’historique des statuts | Code et diff relus; tests applicatifs à réaliser par le binôme | Les choix du binôme ont été appliqués : limite par adresse e-mail, message d’attente, journalisation des échecs et annulations, affichage des statuts séparément |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Les premières formulations ne correspondaient pas au vocabulaire du projet; elles ont été repérées en relisant le fichier et les noms utilisés dans l’application.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | Non consignée | Limitation des demandes, complétion du journal et historique des statuts d’emprunt | Vérification d’e-mail et tests manuels | Aucun blocage technique consigné |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification, réinitialisation du mot de passe, comptes, rôles, livres, profil et paramètres. |
| Membre 2 (ETU 2) | Squelette Flight, interface, clients, emprunts, tableau de bord et journal d’audit. |

---

## Bilan de la partie 1

**Points réussis :** La réinitialisation du mot de passe utilise un jeton aléatoire, haché, expirant et à usage unique. Un journal paginé des actions d’administration et de prêt est déjà en place.

**Difficultés principales :** La vérification d’e-mail n’est pas mise en place. Les tests manuels de sécurité restent à consigner.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** La base ne garde que l’empreinte du jeton de réinitialisation. Le lien brut ne sert qu’une fois et expire après une heure; le fichier de test qui le contient doit être protégé.

**Points à reprendre avec l'enseignant :** Confirmer si la vérification d’e-mail et l’historique détaillé des changements d’état sont obligatoires pour la partie 1, et si les échecs de connexion doivent apparaître dans le journal d’audit.
