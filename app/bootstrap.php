<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/core/Idempotence.php';

Flight::register('db', 'PDO', array(
    'sqlite:' . DB_PATH,
    null,
    null,
    array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    )
), function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/api/routes.php';

$pdo = Flight::db();
$pdo->exec('CREATE TABLE IF NOT EXISTS requete_idempotente (
    cle_hash TEXT PRIMARY KEY,
    operation TEXT NOT NULL,
    scope_hash TEXT NOT NULL,
    donnees_hash TEXT NOT NULL,
    resultat_id INTEGER NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)');

$colonnesUtilisateur = $pdo->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_ASSOC);
if (!array_filter($colonnesUtilisateur, function ($colonne) { return $colonne['name'] === 'email_verifie_le'; })) {
    $pdo->exec('ALTER TABLE utilisateur ADD COLUMN email_verifie_le TEXT');
}

$colonnesJeton = $pdo->query('PRAGMA table_info(jeton)')->fetchAll(PDO::FETCH_ASSOC);
if (!array_filter($colonnesJeton, function ($colonne) { return $colonne['name'] === 'type'; })) {
    $pdo->exec("ALTER TABLE jeton ADD COLUMN type TEXT NOT NULL DEFAULT 'reset_mdp'");
}
if (!array_filter($colonnesJeton, function ($colonne) { return $colonne['name'] === 'email_cible'; })) {
    $pdo->exec('ALTER TABLE jeton ADD COLUMN email_cible TEXT');
}
if (!array_filter($colonnesJeton, function ($colonne) { return $colonne['name'] === 'cree_le'; })) {
    $pdo->exec("ALTER TABLE jeton ADD COLUMN cree_le TEXT NOT NULL DEFAULT (datetime('now'))");
}
