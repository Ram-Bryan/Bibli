-- ============================================================
-- Bibliothèque : schéma SQLite (Flight PHP)
-- À exécuter une fois, puis charger les données de démo :
--   sqlite3 data/biblio.db < database/schema.sql
--   sqlite3 data/biblio.db < database/seed.sql
-- IMPORTANT : activer aussi les clés étrangères à chaque connexion PDO :
--   $pdo->exec('PRAGMA foreign_keys = ON');
--
-- Correspondance avec le cahier des charges :
--   User -> utilisateur | Customer -> client | Category -> categorie
--   Product -> livre (+ auteur) | Order -> emprunt | OrderLine -> emprunt_fille
-- ============================================================

PRAGMA foreign_keys = ON;

-- ============================================================
-- 1. Rôles
-- ============================================================

CREATE TABLE role (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    code    TEXT NOT NULL UNIQUE,
    libelle TEXT NOT NULL
);

-- ============================================================
-- 2. Comptes du personnel
-- ============================================================

CREATE TABLE utilisateur (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    id_role      INTEGER NOT NULL DEFAULT 1 REFERENCES role(id),
    nom          TEXT NOT NULL,
    prenom       TEXT NOT NULL,
    email        TEXT NOT NULL UNIQUE COLLATE NOCASE,
    email_verifie_le TEXT,
    mdp          TEXT NOT NULL,
    langue       TEXT NOT NULL DEFAULT 'fr',
    cree_le      TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le  TEXT
);

CREATE TABLE preference_utilisateur (
    id_utilisateur       INTEGER PRIMARY KEY REFERENCES utilisateur(id) ON DELETE CASCADE,
    notifications_actives INTEGER NOT NULL DEFAULT 1 CHECK (notifications_actives IN (0, 1)),
    modifie_le            TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TRIGGER initialiser_preferences_utilisateur
AFTER INSERT ON utilisateur
BEGIN
    INSERT INTO preference_utilisateur (id_utilisateur) VALUES (NEW.id);
END;

CREATE TABLE tentative_connexion (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    email   TEXT NOT NULL,
    ip      TEXT NOT NULL,
    date    TEXT NOT NULL DEFAULT (datetime('now')),
    succes  INTEGER NOT NULL DEFAULT 0 CHECK (succes IN (0, 1))
);

CREATE TABLE jeton (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    type            TEXT NOT NULL DEFAULT 'reset_mdp' CHECK (type IN ('reset_mdp', 'verif_email', 'changement_email')),
    email_cible     TEXT,
    jeton_hash      TEXT NOT NULL UNIQUE,
    cree_le         TEXT NOT NULL DEFAULT (datetime('now')),
    expire_le       TEXT NOT NULL,
    utilise_le      TEXT
);

CREATE TABLE demande_reinitialisation (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash  TEXT NOT NULL,
    cree_le     TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE parametre (
    cle     TEXT PRIMARY KEY,
    valeur  TEXT
);

-- ============================================================
-- 3. Catalogue
-- ============================================================

CREATE TABLE auteur (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE COLLATE NOCASE
);

CREATE TABLE categorie (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle  TEXT NOT NULL UNIQUE COLLATE NOCASE
);

CREATE TABLE livre (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    titre         TEXT NOT NULL,
    id_auteur     INTEGER NOT NULL REFERENCES auteur(id),
    id_categorie  INTEGER REFERENCES categorie(id),
    isbn          TEXT UNIQUE,
    annee         INTEGER,
    description   TEXT,
    cree_le       TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le   TEXT
);

-- ============================================================
-- 4. Clients (lecteurs)
-- ============================================================

CREATE TABLE client (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT NOT NULL,
    prenom       TEXT NOT NULL,
    telephone    TEXT,
    email        TEXT UNIQUE COLLATE NOCASE,
    cree_le      TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le  TEXT
);

-- ============================================================
-- 5. Emprunts
-- ============================================================

CREATE TABLE emprunt (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_client       INTEGER NOT NULL REFERENCES client(id),
    id_utilisateur  INTEGER NOT NULL REFERENCES utilisateur(id),
    emprunte_le     TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE emprunt_fille (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    id_emprunt       INTEGER NOT NULL REFERENCES emprunt(id) ON DELETE CASCADE,
    id_livre         INTEGER NOT NULL REFERENCES livre(id),
    retour_prevu_le  TEXT NOT NULL,
    rendu_le         TEXT
);

-- Historique indépendant des lignes afin de conserver aussi les annulations,
-- qui suppriment physiquement l'emprunt et ses lignes.
CREATE TABLE historique_statut_emprunt (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    id_emprunt        INTEGER NOT NULL,
    id_ligne_emprunt  INTEGER,
    livre_titre       TEXT,
    ancien_statut     TEXT,
    nouveau_statut    TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours', 'en_retard', 'rendu', 'annule')),
    id_utilisateur    INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
    cree_le           TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE journal (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur  INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
    action          TEXT NOT NULL,    -- 'creation', 'suppression', 'restauration', 'changement_role', 'retour'...
    entite          TEXT NOT NULL,    -- 'livre', 'client', 'utilisateur', 'emprunt'
    id_entite       INTEGER,
    cree_le         TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE requete_idempotente (
    cle_hash        TEXT PRIMARY KEY,
    operation       TEXT NOT NULL,
    scope_hash      TEXT NOT NULL,
    donnees_hash    TEXT NOT NULL,
    resultat_id     INTEGER NOT NULL,
    cree_le         TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 7. Index
-- ============================================================

CREATE INDEX idx_utilisateur_role      ON utilisateur(id_role);
CREATE INDEX idx_tentative_email_date  ON tentative_connexion(email, date);
CREATE INDEX idx_jeton_utilisateur     ON jeton(id_utilisateur);
CREATE INDEX idx_demande_reinit_email_date ON demande_reinitialisation(email_hash, cree_le);
CREATE INDEX idx_livre_titre           ON livre(titre);
CREATE INDEX idx_livre_auteur          ON livre(id_auteur);
CREATE INDEX idx_livre_categorie       ON livre(id_categorie);
CREATE INDEX idx_client_nom            ON client(nom, prenom);
CREATE INDEX idx_emprunt_client        ON emprunt(id_client);
CREATE INDEX idx_emprunt_utilisateur   ON emprunt(id_utilisateur);
CREATE INDEX idx_emprunt_fille_emprunt ON emprunt_fille(id_emprunt);
CREATE INDEX idx_emprunt_fille_livre   ON emprunt_fille(id_livre);
CREATE INDEX idx_historique_emprunt_date ON historique_statut_emprunt(id_emprunt, cree_le);
CREATE UNIQUE INDEX idx_historique_retard_ligne ON historique_statut_emprunt(id_ligne_emprunt)
    WHERE nouveau_statut = 'en_retard' AND id_ligne_emprunt IS NOT NULL;
CREATE INDEX idx_journal_date          ON journal(cree_le);

CREATE UNIQUE INDEX idx_un_emprunt_en_cours
    ON emprunt_fille(id_livre) WHERE rendu_le IS NULL;

CREATE VIEW v_livre_statut AS
SELECT l.id AS id,
       l.id AS id_livre,
       l.titre,
       l.id_auteur,
       a.nom AS auteur,
       l.id_categorie,
       c.libelle AS categorie,
       l.isbn,
       l.annee,
       l.description,
       l.cree_le,
       l.supprime_le,
       ef.id AS id_emprunt_fille,
       e.id AS id_emprunt,
       cl.prenom || ' ' || cl.nom AS client,
       e.emprunte_le,
       CASE
           WHEN ef.id IS NULL THEN 'disponible'
           WHEN ef.retour_prevu_le < date('now') THEN 'en_retard'
           ELSE 'emprunte'
       END AS statut,
       CASE WHEN ef.id IS NULL THEN 0 ELSE 1 END AS est_emprunte,
       CASE WHEN ef.id IS NOT NULL AND ef.retour_prevu_le < date('now') THEN 1 ELSE 0 END AS en_retard,
       ef.retour_prevu_le AS echeance,
       ef.retour_prevu_le,
       cl.id AS id_client,
       cl.nom AS client_nom,
       cl.prenom AS client_prenom
FROM livre l
JOIN auteur a ON a.id = l.id_auteur
LEFT JOIN categorie c ON c.id = l.id_categorie
LEFT JOIN emprunt_fille ef ON ef.id_livre = l.id AND ef.rendu_le IS NULL
LEFT JOIN emprunt e ON e.id = ef.id_emprunt
LEFT JOIN client cl ON cl.id = e.id_client;
