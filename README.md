# Bibliothèque

Application de gestion d'une bibliothèque réalisée en PHP avec FlightPHP et SQLite. Elle permet de gérer les livres, les clients, les emprunts, les comptes et les rôles, ainsi que les profils, préférences et actions d'administration.

## Prérequis

- PHP 8 ou plus récent, avec les extensions `PDO` et `pdo_sqlite` activées
- Composer
- SQLite (la commande `sqlite3` est utile pour initialiser la base)

Vérifier la présence des extensions avec `php -m` : `PDO` et `pdo_sqlite` doivent apparaître.

## Installation

Depuis la racine du projet :

```bash
composer install
mkdir -p data
sqlite3 data/biblio.db < database/schema.sql && sqlite3 data/biblio.db < database/seed.sql
```

`database/schema.sql` et `database/seed.sql` crée le schéma SQLite et insère les données de démonstration. Il est prévu pour une base vide : ne le relancez pas sur une base déjà initialisée. Pour repartir de zéro, sauvegardez d'abord vos données, puis supprimez `data/biblio.db` et exécutez à nouveau le script.


## Lancement en local

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Ouvrez ensuite [http://127.0.0.1:8000](http://127.0.0.1:8000). Le serveur PHP intégré sert les fichiers publics (CSS, JavaScript, images) et transmet les autres URL à FlightPHP.

Pour Apache, configurez `public/` comme racine web et activez `mod_rewrite` et les règles de `public/.htaccess`. Ne rendez pas accessibles depuis le web les dossiers `app/`, `database/` ou `data/`.

## Comptes de démonstration

Les comptes suivants sont créés par le script SQL. Les mots de passe sont ceux indiqués dans `database/schema.sql` et `database/seed.sql`.

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@gmail.com` | `admin123` |
| Gestionnaire | `marie@gmail.com` | `marie123` |
| Utilisateur | `jean@gmail.com` | `jean123` |
| Utilisateur | `lucie@gmail.com` | `lucie123` |

Ces comptes servent uniquement à la démonstration locale. Changez-les avant tout déploiement partagé.

## Pages principales

- `/` : tableau de bord
- `/livres` : catalogue et gestion des livres
- `/clients` : gestion des lecteurs
- `/emprunts` : gestion et historique des emprunts
- `/comptes` : comptes du personnel et corbeille (administrateur)
- `/connexion` et `/inscription` : authentification
- `/profil` : informations personnelles et mot de passe
- `/parametres` : règles de prêt et de connexion (administrateur)
- `/mot-de-passe-oublie` : demande de réinitialisation

Les accès aux actions sont contrôlés selon le rôle. Les clients de la bibliothèque sont distincts des comptes du personnel.

La langue française ou anglaise est choisie dans le profil. Les principaux libellés de navigation et du tableau de bord suivent ce choix. Le profil contient aussi une préférence de notifications par compte; l’envoi de notifications n’est pas encore relié aux événements de l’application.

## Fonctions incomplètes et limites connues

- **Envoi des courriels** : les liens de réinitialisation et de vérification sont consignés dans `data/emails.log`; aucun courriel réel n’est envoyé.
- **Notifications** : la préférence est enregistrée, mais aucun envoi n’est relié aux événements de l’application.
- **Traductions** : seuls les libellés principaux de navigation et du tableau de bord sont traduits; plusieurs pages restent en français.
- **Gestion de la perte de connexion** : un mécanisme de réessai idempotent est en place pour les créations de clients, livres, comptes et emprunts; les essais manuels complets restent à consigner.
- **Préférences multi-navigateurs** : la persistance après reconnexion depuis un autre navigateur reste à vérifier.
- **Tests de sécurité** : les scénarios manuels de la partie 1 restent à exécuter et à consigner.
- **Livrables de conception** : le diagramme des données, le tableau des droits, le persona/parcours, les références d’accessibilité et certaines maquettes/retours utilisateurs restent à compléter.
- **Route de développement** : `/dev/connexion` existe encore et doit être supprimée avant la livraison finale; elle est limitée au mode debug.
- **Démonstration** : le scénario complet du niveau 3 doit être exécuté et consigné par les deux membres du binôme.

Pour une base existante créée avant l’ajout de `preference_utilisateur`, appliquez une fois le SQL suivant :

```sql
CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id) ON DELETE CASCADE,
    notifications_actives INTEGER NOT NULL DEFAULT 1 CHECK (notifications_actives IN (0, 1)),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE TRIGGER IF NOT EXISTS initialiser_preferences_utilisateur
AFTER INSERT ON utilisateur
BEGIN
    INSERT INTO preference_utilisateur (id_utilisateur) VALUES (NEW.id);
END;
INSERT OR IGNORE INTO preference_utilisateur (id_utilisateur)
SELECT id FROM utilisateur WHERE supprime_le IS NULL;
```

## Configuration

La configuration se trouve dans `app/config.php` :

- `DB_PATH` permet de choisir le fichier SQLite ; par défaut, l'application utilise `data/biblio.db`.
- `APP_DEBUG` active les détails d'erreur pour le développement ; sa valeur par défaut est `false`. Gardez cette option désactivée en production.

Exemple pour lancer l'application avec un autre fichier de base :

```bash
DB_PATH=/chemin/vers/biblio.db php -S 127.0.0.1:8000 -t public public/router.php
```

La demande de réinitialisation du mot de passe écrit le lien dans `data/emails.log` pour les essais locaux ; aucun e-mail n'est envoyé.
Les demandes de réinitialisation sont limitées selon les valeurs `max_demandes_reinitialisation` et `fenetre_demandes_reinitialisation_minutes`, réglables dans la page Paramètres. Les valeurs initiales sont 3 demandes par adresse e-mail sur 15 minutes. Le message affiché reste identique lorsque la limite est atteinte. Une nouvelle table et son index sont créés par `database/schema.sql`. Pour une base déjà initialisée, exécutez une fois :

```sql
DROP TABLE IF EXISTS demande_reinitialisation;
CREATE TABLE demande_reinitialisation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_demande_reinit_email_date ON demande_reinitialisation(email_hash, cree_le);
```

L'historique des statuts est créé dans `database/schema.sql`. Pour une base existante, exécutez une fois les instructions suivantes :

```sql
CREATE TABLE historique_statut_emprunt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_emprunt INTEGER NOT NULL,
    id_ligne_emprunt INTEGER,
    livre_titre TEXT,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours', 'en_retard', 'rendu', 'annule')),
    id_utilisateur INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_historique_emprunt_date ON historique_statut_emprunt(id_emprunt, cree_le);
CREATE UNIQUE INDEX idx_historique_retard_ligne ON historique_statut_emprunt(id_ligne_emprunt)
    WHERE nouveau_statut = 'en_retard' AND id_ligne_emprunt IS NOT NULL;
```

Les changements antérieurs ne peuvent pas être reconstitués; l'historique commencera à partir de cette mise à jour.

## Structure du projet

- `app/controllers/` : traitement des requêtes et règles applicatives
- `app/models/` : accès aux données
- `app/views/` : pages et composants HTML rendus par FlightPHP
- `app/routes.php` : routes de l'application
- `public/` : point d'entrée et ressources web (CSS, JavaScript)
- `database/schema.sql` et `database/seed.sql` : schéma et données de démonstration SQLite
- `docs/` : cahier des charges, avancement et documentation du projet
