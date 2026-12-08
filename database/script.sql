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
    mdp          TEXT NOT NULL,
    langue       TEXT NOT NULL DEFAULT 'fr',
    cree_le      TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le  TEXT
);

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
    jeton_hash      TEXT NOT NULL UNIQUE,
    expire_le       TEXT NOT NULL,
    utilise_le      TEXT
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
-- 9. DONNÉES DE DÉMONSTRATION
-- ============================================================

-- ---------- 9.1 Rôles ----------
INSERT INTO role (id, code, libelle) VALUES
    (1, 'utilisateur',  'Utilisateur'),
    (2, 'gestionnaire', 'Gestionnaire'),
    (3, 'admin',        'Administrateur');

-- ---------- 9.2 Personnel (9 comptes, 1 seul admin) ----------
-- admin123 / marie123 / jean123 / lucie123 / camille123
-- antoine123 / julie123 / thomas123 / sophie123
INSERT INTO utilisateur (id, id_role, nom, prenom, email, mdp) VALUES
    (1, 3, 'Admin',     'Super',   'admin@gmail.com',   '$2y$10$JS3uxFKcb3ErXNM8yywqiehshhi4o53/ospiRgb0Pkf3GU5gxS/4i'),
    (2, 2, 'Dupont',    'Marie',   'marie@gmail.com',   '$2y$10$bm2hHjcO0c3i1W5DD0uyB.NriOKoc1mXRloI0U7TvkyQaeXd3oTD.'),
    (3, 1, 'Jean',      'Paul',    'jean@gmail.com',    '$2y$10$NfWIGXw/jorYFUrf/szmF.0ZifKaSR0mz5G/xmuZq3XXGEg0LQdzu'),
    (4, 1, 'Bernard',   'Lucie',   'lucie@gmail.com',   '$2y$10$PWV96GI4wapoa30VEh9IC.L8kdj5qwnCDHkgj7q551aiRYTWuFiB6'),
    (5, 2, 'Rousseau',  'Camille', 'camille@gmail.com', '$2y$10$d.S51MbkmZqChVEZ2ADYduNsMT9ka4tgEB1zVabaRz.Z9sqGf.seG'),
    (6, 2, 'Garnier',   'Antoine', 'antoine@gmail.com', '$2y$10$IyJZL090wGJAjQGhmM0QGumHiu2MuE0L981Fl8Mxx0SE8.lopCSPe'),
    (7, 1, 'Faure',     'Julie',   'julie@gmail.com',   '$2y$10$ET2oUcaaN/DJQHvp.Soezu0/f47Z61ZnWtCH8yyh3FsnVWlzt8dne'),
    (8, 1, 'Andre',     'Thomas',  'thomas@gmail.com',  '$2y$10$DlbqGi530dG/YclEulpgnOnpsBIlVlJrwpk6iJh/lTU0J2nSasjyq'),
    (9, 1, 'Renaud',    'Sophie',  'sophie@gmail.com',  '$2y$10$5dsPfLWd9iYCjSxBVRng4.B2QRbYWOCWjtNjNRdWDnjsuUZi0PGMK');
    
-- ---------- 9.3 Paramètres ----------
INSERT INTO parametre (cle, valeur) VALUES
    ('max_echecs_connexion', '5'),
    ('blocage_minutes',      '15'),
    ('duree_pret_jours',     '14'),
    ('max_livres_client',    '3');

-- ---------- 9.4 Auteurs (26) ----------
INSERT INTO auteur (id, nom) VALUES
    (1,  'Victor Hugo'),
    (2,  'Antoine de Saint-Exupery'),
    (3,  'George Orwell'),
    (4,  'J.K. Rowling'),
    (5,  'Albert Camus'),
    (6,  'Marcel Proust'),
    (7,  'Emile Zola'),
    (8,  'Gustave Flaubert'),
    (9,  'Honore de Balzac'),
    (10, 'Agatha Christie'),
    (11, 'Stephen King'),
    (12, 'Isaac Asimov'),
    (13, 'J.R.R. Tolkien'),
    (14, 'Alexandre Dumas'),
    (15, 'Jules Verne'),
    (16, 'Moliere'),
    (17, 'Charles Baudelaire'),
    (18, 'Haruki Murakami'),
    (19, 'Margaret Atwood'),
    (20, 'Philip K. Dick'),
    (21, 'Ray Bradbury'),
    (22, 'Roald Dahl'),
    (23, 'Simone de Beauvoir'),
    (24, 'Ernest Hemingway'),
    (25, 'Fiodor Dostoievski'),
    (26, 'Franz Kafka');

-- ---------- 9.5 Catégories (11) ----------
INSERT INTO categorie (id, libelle) VALUES
    (1,  'Roman'),
    (2,  'Science-fiction'),
    (3,  'Jeunesse'),
    (4,  'Classique'),
    (5,  'Policier'),
    (6,  'Fantasy'),
    (7,  'Aventure'),
    (8,  'Poésie'),
    (9,  'Essai'),
    (10, 'Horreur'),
    (11, 'Dystopie');

-- ---------- 9.6 Livres (35) ----------
INSERT INTO livre (id, titre, id_auteur, id_categorie, isbn, annee, description) VALUES
    (1,  'Les Miserables',                            1,  4,  '9782070409228', 1862, 'Jean Valjean cherche à reconstruire sa vie dans une France marquée par les inégalités et les bouleversements sociaux.'),
    (2,  'Le Petit Prince',                           2,  3,  '9782070612758', 1943, 'Un aviateur rencontre un jeune voyageur dont les récits invitent à réfléchir à l’amitié et aux liens humains.'),
    (3,  '1984',                                      3,  11, '9782070368228', 1949, 'Dans un régime totalitaire où chaque geste est surveillé, Winston tente de préserver sa liberté de pensée.'),
    (4,  'Harry Potter à l''ecole des sorciers',      4,  6,  '9782070643028', 1997, 'Un jeune garçon découvre le monde des sorciers et commence une nouvelle vie à l’école de Poudlard.'),
    (5,  'Notre-Dame de Paris',                       1,  4,  '9782070413089', 1831, 'Dans le Paris médiéval, les destins de Quasimodo, d’Esmeralda et de la cathédrale se croisent.'),
    (6,  'L''Etranger',                               5,  1,  '9782070360024', 1942, 'Meursault relate avec une indifférence dérangeante les événements qui bouleversent sa vie.'),
    (7,  'Du cote de chez Swann',                     6,  4,  '9782070379248', 1913, 'Premier tome de la Recherche, où la madeleine fait ressurgir les souvenirs d’enfance du narrateur.'),
    (8,  'Germinal',                                  7,  1,  '9782070413171', 1885, 'Les mineurs du Nord se soulèvent pour dénoncer leurs conditions de travail inhumaines.'),
    (9,  'Madame Bovary',                             8,  4,  '9782070413096', 1857, 'Emma Bovary cherche à échapper à la médiocrité provinciale par des rêves romanesques.'),
    (10, 'Le Pere Goriot',                            9,  4,  '9782070413140', 1835, 'Un père se sacrifie pour ses filles ingrates dans le Paris de la Restauration.'),
    (11, 'Mort sur le Nil',                           10, 5,  '9782702437803', 1937, 'Hercule Poirot enquête sur un meurtre commis à bord d''un paquebot sur le Nil.'),
    (12, 'Carrie',                                    11, 10, '9782253150770', 1974, 'Une adolescente humiliée par ses camarades découvre ses pouvoirs télékinésiques.'),
    (13, 'Fondation',                                 12, 2,  '9782253072876', 1951, 'Un mathématicien prédit la chute de l''Empire Galactique et prépare un plan pour sauver la civilisation.'),
    (14, 'Le Seigneur des Anneaux',                   13, 6,  '9782266154116', 1954, 'Frodon doit détruire l''Anneau Unique pour sauver la Terre du Milieu du Seigneur des Ténèbres.'),
    (15, 'Les Trois Mousquetaires',                   14, 7,  '9782070413164', 1844, 'D''Artagnan rejoint les mousquetaires du roi et déjoue les complots du cardinal de Richelieu.'),
    (16, 'Vingt Mille Lieues sous les mers',          15, 7,  '9782070413188', 1870, 'Le capitaine Nemo entraîne ses hôtes dans un voyage fantastique à bord du Nautilus.'),
    (17, 'Le Misanthrope',                            16, 4,  '9782070413201', 1666, 'Alceste, épris d''idéal, fustige l''hypocrisie de la société mondaine.'),
    (18, 'Les Fleurs du Mal',                         17, 8,  '9782070413218', 1857, 'Recueil majeur du symbolisme, entre spleen et idéal.'),
    (19, 'Kafka sur le rivage',                       18, 1,  '9782264056200', 2002, 'Un adolescent fugueur croise la route d''un vieil homme capable de parler aux chats.'),
    (20, 'La Servante ecarlate',                      19, 11, '9782264031702', 1985, 'Dans une théocratie totalitaire, les femmes réduites à la fonction reproductrice tentent de résister.'),
    (21, 'Le Maitre du haut chateau',                 20, 2,  '9782277235255', 1962, 'Uchronie où l''Axe a gagné la Seconde Guerre mondiale et où un livre interdit circule.'),
    (22, 'Fahrenheit 451',                            21, 2,  '9782070413208', 1953, 'Dans un monde où les livres sont brûlés, un pompier commence à douter de sa mission.'),
    (23, 'Charlie et la chocolaterie',                22, 3,  '9782070518354', 1964, 'Un enfant pauvre gagne un ticket d''or pour visiter la mystérieuse chocolaterie de Willy Wonka.'),
    (24, 'Le Deuxieme Sexe',                          23, 9,  '9782070323515', 1949, 'Essai fondateur du féminisme moderne sur la condition des femmes.'),
    (25, 'Le Vieil Homme et la Mer',                  24, 1,  '9782070360543', 1952, 'Un pêcheur cubain lutte seul contre un espadon géant en pleine mer.'),
    (26, 'Les Contemplations',                        1,  8,  '9782070413165', 1856, 'Recueil poétique de Victor Hugo, entre deuil et méditation.'),
    (27, 'La Peste',                                  5,  1,  '9782070360420', 1947, 'La ville d''Oran est frappée par une épidémie de peste ; chacun réagit différemment face à l''absurde.'),
    (28, 'Harry Potter et la chambre des secrets',    4,  6,  '9782070643035', 1998, 'Harry retourne à Poudlard où une créature menace les élèves nés de Moldus.'),
    (29, 'Le Hobbit',                                 13, 6,  '9782266154123', 1937, 'Bilbo Sacquet part à l''aventure avec des nains pour récupérer un trésor gardé par un dragon.'),
    (30, 'Crime et Chatiment',                        25, 4,  '9782070413157', 1866, 'Raskolnikov assassine une usurière et sombre dans la culpabilité et la rédemption.'),
    (31, 'La Metamorphose',                           26, 1,  '9782070368235', 1915, 'Gregor Samsa se réveille un matin transformé en un insecte monstrueux.'),
    (32, 'Le Comte de Monte-Cristo',                  14, 7,  '9782070413173', 1844, 'Trahi et emprisonné injustement, Edmond Dantès prépare une vengeance implacable.'),
    (33, 'Dix Petits Negres',                         10, 5,  '9782702437810', 1939, 'Dix inconnus invités sur une île meurent un par un, selon une comptine.'),
    (34, 'Docteur Sleep',                             11, 10, '9782253150787', 2013, 'Suite de Shining : Danny, adulte, affronte un groupe de vampires psychiques.'),
    (35, 'Ubik',                                      20, 2,  '9782277235256', 1969, 'Dans un futur où la télépathie est courante, Joe Chip tente de comprendre une étrange réalité en décomposition.');

-- ---------- 9.7 Clients (25, dont 1 en corbeille) ----------
INSERT INTO client (id, nom, prenom, telephone, email, supprime_le) VALUES
    -- 15 clients d'origine
    (1,  'Martin',    'Claire', '0600000001', 'claire.martin@mail.com',  NULL),
    (2,  'Durand',    'Hugo',   '0600000002', NULL,                      NULL),
    (3,  'Petit',     'Léa',    '0600000003', 'lea.petit@mail.com',      NULL),
    (4,  'Moreau',    'Tom',    '0600000004', NULL,                      datetime('now', '-3 days')),
    (5,  'Lefevre',   'Emma',   '0600000005', 'emma.lefevre@mail.com',   NULL),
    (6,  'Roux',      'Louis',  '0600000006', NULL,                      NULL),
    (7,  'Fournier',  'Chloe',  '0600000007', 'chloe.f@mail.com',        NULL),
    (8,  'Girard',    'Nathan', '0600000008', NULL,                      NULL),
    (9,  'Bonnet',    'Sarah',  '0600000009', 'sarah.bonnet@mail.com',   NULL),
    (10, 'Lambert',   'Lucas',  '0600000010', NULL,                      NULL),
    (11, 'Fontaine',  'Alice',  '0600000011', 'alice.f@mail.com',        NULL),
    (12, 'Chevalier', 'Jules',  '0600000012', NULL,                      NULL),
    (13, 'Roy',       'Manon',  '0600000013', 'manon.roy@mail.com',      NULL),
    (14, 'Mercier',   'Adam',   '0600000014', NULL,                      NULL),
    (15, 'Blanc',     'Ines',   '0600000015', 'ines.blanc@mail.com',     NULL),
    -- 10 nouveaux clients
    (16, 'Guerin',    'Paul',   '0600000016', 'paul.guerin@mail.com',    NULL),
    (17, 'Colin',     'Rose',   '0600000017', NULL,                      NULL),
    (18, 'Leroy',     'Hugo',   '0600000018', 'hugo.leroy@mail.com',     NULL),
    (19, 'Henry',     'Jade',   '0600000019', 'jade.henry@mail.com',     NULL),
    (20, 'Roussel',   'Theo',   '0600000020', NULL,                      NULL),
    (21, 'Mathieu',   'Emma',   '0600000021', 'emma.mathieu@mail.com',   NULL),
    (22, 'Gautier',   'Louis',  '0600000022', NULL,                      NULL),
    (23, 'Masson',    'Lina',   '0600000023', 'lina.masson@mail.com',    NULL),
    (24, 'Marchand',  'Noah',   '0600000024', NULL,                      NULL),
    (25, 'Dumont',    'Zoe',    '0600000025', 'zoe.dumont@mail.com',     NULL);

-- ---------- 9.8 Emprunts (35 entêtes) ----------
-- Répartis de J-120 à aujourd'hui.
-- Emprunts 1 à 18 : rendus ; 19 à 22 : EN RETARD ;
-- 23 à 30 : en cours (à jour) ; 31 à 35 : nouveaux clients, mix rendu/en cours.
INSERT INTO emprunt (id, id_client, id_utilisateur, emprunte_le) VALUES
    (1,  1,  3, datetime('now', '-120 days')),
    (2,  2,  3, datetime('now', '-115 days')),
    (3,  3,  4, datetime('now', '-110 days')),
    (4,  4,  3, datetime('now', '-105 days')),
    (5,  5,  4, datetime('now', '-100 days')),
    (6,  6,  3, datetime('now', '-95 days')),
    (7,  7,  4, datetime('now', '-90 days')),
    (8,  8,  3, datetime('now', '-85 days')),
    (9,  9,  4, datetime('now', '-80 days')),
    (10, 10, 3, datetime('now', '-75 days')),
    (11, 1,  4, datetime('now', '-70 days')),
    (12, 2,  3, datetime('now', '-65 days')),
    (13, 3,  4, datetime('now', '-60 days')),
    (14, 11, 3, datetime('now', '-55 days')),
    (15, 12, 4, datetime('now', '-50 days')),
    (16, 5,  3, datetime('now', '-45 days')),
    (17, 6,  4, datetime('now', '-40 days')),
    (18, 7,  3, datetime('now', '-35 days')),
    (19, 8,  4, datetime('now', '-30 days')),
    (20, 9,  3, datetime('now', '-25 days')),
    (21, 10, 4, datetime('now', '-20 days')),
    (22, 11, 3, datetime('now', '-15 days')),
    (23, 12, 4, datetime('now', '-10 days')),
    (24, 13, 3, datetime('now', '-7 days')),
    (25, 14, 4, datetime('now', '-5 days')),
    (26, 15, 3, datetime('now', '-3 days')),
    (27, 1,  4, datetime('now', '-1 days')),
    (28, 14, 3, datetime('now', '-2 days')),
    (29, 15, 4, datetime('now', '-4 days')),
    (30, 2,  3, datetime('now', '-1 days')),
    -- 5 nouveaux emprunts pour les nouveaux clients
    (31, 16, 5, datetime('now', '-15 days')),
    (32, 17, 5, datetime('now', '-5 days')),
    (33, 18, 6, datetime('now', '-3 days')),
    (34, 19, 6, datetime('now', '-7 days')),
    (35, 20, 7, datetime('now', '-20 days'));

-- ---------- 9.9 Lignes d'emprunt (47) ----------
INSERT INTO emprunt_fille (id, id_emprunt, id_livre, retour_prevu_le, rendu_le) VALUES
    -- Emprunt 1 (J-120) : rendu
    (1,  1,  1,  date('now', '-106 days'), datetime('now', '-108 days')),
    -- Emprunt 2 (J-115) : 2 livres, rendu
    (2,  2,  2,  date('now', '-101 days'), datetime('now', '-105 days')),
    (3,  2,  3,  date('now', '-101 days'), datetime('now', '-105 days')),
    -- Emprunt 3 (J-110) : rendu
    (4,  3,  5,  date('now', '-96 days'),  datetime('now', '-98 days')),
    -- Emprunt 4 (J-105) : rendu
    (5,  4,  7,  date('now', '-91 days'),  datetime('now', '-93 days')),
    -- Emprunt 5 (J-100) : 2 livres, rendu
    (6,  5,  9,  date('now', '-86 days'),  datetime('now', '-88 days')),
    (7,  5,  10, date('now', '-86 days'),  datetime('now', '-88 days')),
    -- Emprunt 6 (J-95) : rendu
    (8,  6,  12, date('now', '-81 days'),  datetime('now', '-83 days')),
    -- Emprunt 7 (J-90) : 2 livres, rendu
    (9,  7,  14, date('now', '-76 days'),  datetime('now', '-78 days')),
    (10, 7,  15, date('now', '-76 days'),  datetime('now', '-78 days')),
    -- Emprunt 8 (J-85) : rendu
    (11, 8,  17, date('now', '-71 days'),  datetime('now', '-73 days')),
    -- Emprunt 9 (J-80) : rendu
    (12, 9,  19, date('now', '-66 days'),  datetime('now', '-68 days')),
    -- Emprunt 10 (J-75) : 2 livres, rendu
    (13, 10, 21, date('now', '-61 days'),  datetime('now', '-63 days')),
    (14, 10, 22, date('now', '-61 days'),  datetime('now', '-63 days')),
    -- Emprunt 11 (J-70) : rendu
    (15, 11, 24, date('now', '-56 days'),  datetime('now', '-58 days')),
    -- Emprunt 12 (J-65) : rendu
    (16, 12, 26, date('now', '-51 days'),  datetime('now', '-53 days')),
    -- Emprunt 13 (J-60) : 2 livres, rendu
    (17, 13, 28, date('now', '-46 days'),  datetime('now', '-48 days')),
    (18, 13, 29, date('now', '-46 days'),  datetime('now', '-48 days')),
    -- Emprunt 14 (J-55) : rendu
    (19, 14, 30, date('now', '-41 days'),  datetime('now', '-43 days')),
    -- Emprunt 15 (J-50) : rendu
    (20, 15, 31, date('now', '-36 days'),  datetime('now', '-38 days')),
    -- Emprunt 16 (J-45) : rendu
    (21, 16, 33, date('now', '-31 days'),  datetime('now', '-33 days')),
    -- Emprunt 17 (J-40) : rendu
    (22, 17, 34, date('now', '-26 days'),  datetime('now', '-28 days')),
    -- Emprunt 18 (J-35) : rendu
    (23, 18, 35, date('now', '-21 days'),  datetime('now', '-23 days')),

    -- Emprunt 19 (J-30) : EN RETARD
    (24, 19, 1,  date('now', '-16 days'),  NULL),
    -- Emprunt 20 (J-25) : 2 livres EN RETARD
    (25, 20, 4,  date('now', '-11 days'),  NULL),
    (26, 20, 6,  date('now', '-11 days'),  NULL),
    -- Emprunt 21 (J-20) : EN RETARD
    (27, 21, 8,  date('now', '-6 days'),   NULL),
    -- Emprunt 22 (J-15) : 2 livres EN RETARD
    (28, 22, 11, date('now', '-1 days'),   NULL),
    (29, 22, 13, date('now', '-1 days'),   NULL),

    -- Emprunt 23 (J-10) : en cours
    (30, 23, 16, date('now', '+4 days'),   NULL),
    -- Emprunt 24 (J-7) : 2 livres en cours
    (31, 24, 18, date('now', '+7 days'),   NULL),
    (32, 24, 20, date('now', '+7 days'),   NULL),
    -- Emprunt 25 (J-5) : en cours
    (33, 25, 23, date('now', '+9 days'),   NULL),
    -- Emprunt 26 (J-3) : en cours
    (34, 26, 25, date('now', '+11 days'),  NULL),
    -- Emprunt 27 (J-1) : en cours
    (35, 27, 27, date('now', '+13 days'),  NULL),
    -- Emprunt 28 (J-2) : 2 livres en cours
    (36, 28, 33, date('now', '+12 days'),  NULL),
    (37, 28, 34, date('now', '+12 days'),  NULL),
    -- Emprunt 29 (J-4) : 2 livres en cours
    (38, 29, 2,  date('now', '+10 days'),  NULL),
    (39, 29, 3,  date('now', '+10 days'),  NULL),
    -- Emprunt 30 (J-1) : 2 livres en cours
    (40, 30, 5,  date('now', '+13 days'),  NULL),
    (41, 30, 7,  date('now', '+13 days'),  NULL),

    -- Emprunt 31 (J-15, client 16) : rendu
    (42, 31, 9,  date('now', '-1 days'),   datetime('now', '-3 days')),
    -- Emprunt 32 (J-5, client 17) : 2 livres en cours
    (43, 32, 10, date('now', '+9 days'),   NULL),
    (44, 32, 12, date('now', '+9 days'),   NULL),
    -- Emprunt 33 (J-3, client 18) : en cours
    (45, 33, 14, date('now', '+11 days'),  NULL),
    -- Emprunt 34 (J-7, client 19) : 2 livres en cours
    (46, 34, 19, date('now', '+7 days'),   NULL),
    (47, 34, 21, date('now', '+7 days'),   NULL);