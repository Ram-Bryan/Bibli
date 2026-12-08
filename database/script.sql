-- ============================================================
-- Bibliothèque : schéma SQLite (Flight PHP)
-- À exécuter une fois : sqlite3 data/biblio.db < database/script.sql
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
-- Le « visiteur » n'est pas stocké : c'est l'absence de session.
-- niveau : 1 < 2 < 3, un rôle a tous les droits des niveaux inférieurs.
-- ============================================================

CREATE TABLE role (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    code    TEXT NOT NULL UNIQUE,          -- 'utilisateur' | 'gestionnaire' | 'admin'
    libelle TEXT NOT NULL
);

-- ============================================================
-- 2. Comptes du personnel (authentification, autorisation, profil)
-- ============================================================

CREATE TABLE utilisateur (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    id_role      INTEGER NOT NULL DEFAULT 1 REFERENCES role(id),
    nom          TEXT NOT NULL,
    prenom       TEXT NOT NULL,
    email        TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mdp          TEXT NOT NULL,             -- password_hash() PHP, jamais en clair
    langue       TEXT NOT NULL DEFAULT 'fr',
    cree_le      TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le  TEXT                       -- suppression logique (NULL = actif)
);

-- Tentatives de connexion (anti brute-force), par e-mail saisi
CREATE TABLE tentative_connexion (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    email   TEXT NOT NULL,
    ip      TEXT NOT NULL,
    date    TEXT NOT NULL DEFAULT (datetime('now')),
    succes  INTEGER NOT NULL DEFAULT 0 CHECK (succes IN (0, 1))
);

-- Jetons de réinitialisation du mot de passe (on stocke le HASH du jeton)
CREATE TABLE jeton (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
    jeton_hash      TEXT NOT NULL UNIQUE,
    expire_le       TEXT NOT NULL,          -- jamais de jeton sans expiration
    utilise_le      TEXT                    -- NULL = pas encore utilisé
);

-- Paramètres applicatifs (clé / valeur)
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
-- 4. Clients (les lecteurs : ils n'ont PAS de compte)
-- ============================================================

CREATE TABLE client (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT NOT NULL,
    prenom       TEXT NOT NULL,
    telephone    TEXT,
    email        TEXT UNIQUE COLLATE NOCASE,   -- NULL autorisé
    cree_le      TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le  TEXT
);

-- ============================================================
-- 5. Emprunts (entête + lignes)
-- emprunt       : qui emprunte (client), qui a saisi (utilisateur), quand
-- emprunt_fille : un livre par ligne, avec échéance et date de retour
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
    rendu_le         TEXT                       -- NULL = encore emprunté
);


-- ============================================================
-- 7. Index
-- ============================================================

CREATE INDEX idx_utilisateur_role      ON utilisateur(id_role);
CREATE INDEX idx_tentative_email_date  ON tentative_connexion(email, date);
CREATE INDEX idx_jeton_utilisateur     ON jeton(id_utilisateur);
CREATE INDEX idx_livre_titre           ON livre(titre);
CREATE INDEX idx_livre_auteur          ON livre(id_auteur);
CREATE INDEX idx_livre_categorie       ON livre(id_categorie);
CREATE INDEX idx_client_nom            ON client(nom, prenom);
CREATE INDEX idx_emprunt_client        ON emprunt(id_client);
CREATE INDEX idx_emprunt_utilisateur   ON emprunt(id_utilisateur);
CREATE INDEX idx_emprunt_fille_emprunt ON emprunt_fille(id_emprunt);
CREATE INDEX idx_emprunt_fille_livre   ON emprunt_fille(id_livre);

-- Un livre ne peut avoir qu'un seul emprunt en cours à la fois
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

-- ============================================================
-- 9. Données de démonstration
-- ============================================================

INSERT INTO role (id, code, libelle) VALUES
    (1, 'utilisateur',  'Utilisateur'),
    (2, 'gestionnaire', 'Gestionnaire'),
    (3, 'admin',        'Administrateur');

/*

admin123
marie123
jean123
lucie123

*/
INSERT INTO utilisateur (id, id_role, nom, prenom, email, mdp) VALUES
    (1, 3, 'Admin',   'Super', 'admin@gmail.com', '$2y$10$JS3uxFKcb3ErXNM8yywqiehshhi4o53/ospiRgb0Pkf3GU5gxS/4i'),
    (2, 2, 'Dupont',  'Marie', 'marie@gmail.com', '$2y$10$bm2hHjcO0c3i1W5DD0uyB.NriOKoc1mXRloI0U7TvkyQaeXd3oTD.'),
    (3, 1, 'Jean',    'Paul',  'jean@gmail.com',  '$2y$10$NfWIGXw/jorYFUrf/szmF.0ZifKaSR0mz5G/xmuZq3XXGEg0LQdzu'),
    (4, 1, 'Bernard', 'Lucie', 'lucie@gmail.com', '$2y$10$PWV96GI4wapoa30VEh9IC.L8kdj5qwnCDHkgj7q551aiRYTWuFiB6');

INSERT INTO auteur (id, nom) VALUES
    (1, 'Victor Hugo'),
    (2, 'Antoine de Saint-Exupery'),
    (3, 'George Orwell'),
    (4, 'J.K. Rowling');

INSERT INTO categorie (id, libelle) VALUES
    (1, 'Roman'),
    (2, 'Science-fiction'),
    (3, 'Jeunesse'),
    (4, 'Classique');

INSERT INTO livre (id, titre, id_auteur, id_categorie, isbn, annee, description) VALUES
    (1, 'Les Miserables',                        1, 4, '9782070409228', 1862, 'Jean Valjean cherche à reconstruire sa vie dans une France marquée par les inégalités et les bouleversements sociaux.'),
    (2, 'Le Petit Prince',                       2, 3, '9782070612758', 1943, 'Un aviateur rencontre un jeune voyageur dont les récits invitent à réfléchir à l’amitié et aux liens humains.'),
    (3, '1984',                                  3, 2, '9782070368228', 1949, 'Dans un régime totalitaire où chaque geste est surveillé, Winston tente de préserver sa liberté de pensée.'),
    (4, 'Harry Potter à l''ecole des sorciers',  4, 3, '9782070643028', 1997, 'Un jeune garçon découvre le monde des sorciers et commence une nouvelle vie à l’école de Poudlard.'),
    (5, 'Notre-Dame de Paris',                   1, 4, '9782070413089', 1831, 'Dans le Paris médiéval, les destins de Quasimodo, d’Esmeralda et de la cathédrale se croisent.' );

-- Le client 4 est dans la corbeille (suppression logique)
INSERT INTO client (id, nom, prenom, telephone, email, supprime_le) VALUES
    (1, 'Martin',  'Claire', '0600000001', 'claire.martin@mail.com', NULL),
    (2, 'Durand',  'Hugo',   '0600000002', NULL,                     NULL),
    (3, 'Petit',   'Léa',    '0600000003', 'lea.petit@mail.com',     NULL),
    (4, 'Moreau',  'Tom',    '0600000004', NULL,                     datetime('now', '-3 days'));

-- Emprunts : entêtes (saisis par le personnel)
INSERT INTO emprunt (id, id_client, id_utilisateur, emprunte_le) VALUES
    (1, 1, 3, datetime('now', '-10 days')),
    (2, 2, 3, datetime('now', '-30 days')),
    (3, 3, 4, datetime('now', '-25 days'));

-- Emprunts : lignes
INSERT INTO emprunt_fille (id, id_emprunt, id_livre, retour_prevu_le, rendu_le) VALUES
    (1, 1, 3, date('now', '+4 days'),  NULL),                         -- 1984 : en cours
    (2, 2, 2, date('now', '-16 days'), datetime('now', '-18 days')),  -- Le Petit Prince : rendu
    (3, 3, 4, date('now', '-11 days'), NULL),                         -- Harry Potter : EN RETARD
    (4, 3, 5, date('now', '-11 days'), datetime('now', '-12 days'));  -- Notre-Dame : rendu (même emprunt, 2 lignes)

INSERT INTO parametre (cle, valeur) VALUES
    ('max_echecs_connexion', '5'),
    ('blocage_minutes',      '15'),
    ('duree_pret_jours',     '14'),
    ('max_livres_client',    '3');