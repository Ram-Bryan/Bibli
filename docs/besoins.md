# Les besoins fondamentaux d'une application
Dix besoins : présenter, détailler, repérer les pièges
Rojo RABENANAHARY · ITUniversity

## Chaque besoin se déroule en trois temps
1. **Présenter et questionner** — Une question pour la salle
2. **Lister les éléments typiques** — Les écrans et fonctions attendus
3. **Repérer les pièges** — Les erreurs fréquentes en projet

---

## BESOIN 1 SUR 10 • AUTHENTIFICATION
### Toute application commence par savoir qui est devant l'écran
**POUR ÉCHANGER**
Pourquoi ne jamais stocker un mot de passe en clair ?

### Authentification : les éléments typiques
- Inscription
- Connexion et déconnexion
- Mot de passe oublié
- Session ou jeton (JWT)
- Vérification de l'adresse e-mail

### Authentification : les pièges à éviter
- Mot de passe en clair en base
- Jeton sans date d'expiration
- Erreur trop précise (« e-mail inconnu »)
- Aucune limite de tentatives
- Secret JWT écrit dans le code

### Choix retenu pour le projet

Pour ce projet, le mot de passe doit contenir au moins **6 caractères**, une majuscule, une minuscule, un chiffre et un caractère spécial. Cette règle est contrôlée côté serveur lors de la création d'un compte. Le mot de passe est stocké avec `password_hash()` et vérifié avec `password_verify()`.

---

## BESOIN 2 SUR 10 · AUTORISATION
### Être connecté ne donne pas tous les droits
**POUR ÉCHANGER**
Masquer un bouton suffit-il à protéger une action ?

### Autorisation : les éléments typiques
- Rôles (admin, utilisateur)
- Pages protégées
- Routes d'API protégées
- Droits par action
- Propriété des données

### Autorisation : les pièges à éviter
- Contrôle uniquement côté interface
- Rôle envoyé par le client
- Route d'API oubliée
- Accès aux données d'autrui par l'id
- Trop de rôles à maintenir

---

## BESOIN 3 SUR 10 · NAVIGATION
### L'utilisateur doit toujours savoir où il est et comment repartir
**POUR ÉCHANGER**
Que voit un visiteur qui tape une adresse inexistante ?

### Navigation : les éléments typiques
- Menu principal
- Routes (une adresse par écran)
- Fil d'Ariane
- Page d'accueil
- Page 404

### Navigation : les pièges à éviter
- Même menu pour tous les rôles
- Aucun retour arrière possible
- Liens morts
- État perdu au rafraîchissement
- Trop de niveaux à traverser

---

## BESOIN 4 SUR 10 · LISTE
### Une liste inutilisable rend l'application inutilisable
**POUR ÉCHANGER**
Que se passe-t-il avec 100 000 lignes à afficher ?

### Liste : les éléments typiques
- Tableau ou cartes
- Tri par colonne
- Recherche
- Filtres
- Pagination

### Liste : les pièges à éviter
- Tout charger d'un seul coup
- Recherche à chaque frappe sans délai
- Tri limité à la page courante
- Liste vide sans message
- Filtres perdus au retour

---

## BESOIN 5 SUR 10 · DÉTAIL
### Le détail relie un élément à tout son contexte
**POUR ÉCHANGER**
Quelles données liées afficher sans ralentir la page ?

### Détail : les éléments typiques
- Informations principales
- Données liées
- Historique
- Actions possibles
- Retour vers la liste

### Détail : les pièges à éviter
- Identifiant inexistant non géré
- Requêtes multiples pour une page (N+1)
- Données sensibles exposées
- Actions visibles sans droit
- Lien impossible à partager

---

## BESOIN 6 SUR 10 · FORMULAIRE
### Un formulaire transforme une intention en données fiables
**POUR ÉCHANGER**
Qui valide en dernier : le client ou le serveur ?

### Formulaire : les éléments typiques
- Champs typés
- Validation
- Messages d'erreur
- Valeurs par défaut
- Annuler et enregistrer

### Formulaire : les pièges à éviter
- Validation côté client seulement
- Message d'erreur vague
- Double envoi du formulaire
- Saisie perdue après une erreur
- Trop de champs d'un coup
