<?php
require_once __DIR__ . '/config.php';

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
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';

$pdo = Flight::db();

$colonnesUtilisateur = $pdo->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_ASSOC);
if (!array_filter($colonnesUtilisateur, function ($colonne) { return $colonne['name'] === 'email_verifie_le'; })) {
    $pdo->exec('ALTER TABLE utilisateur ADD COLUMN email_verifie_le TEXT');
}

if ($pdo->query("SELECT COUNT(*) FROM pragma_table_info('utilisateur') WHERE name='email_verifie_le'")->fetchColumn()) {
    $pdo->exec("UPDATE utilisateur SET email_verifie_le = datetime('now')
                WHERE email_verifie_le IS NULL AND email <> 'lucie@gmail.com'");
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
