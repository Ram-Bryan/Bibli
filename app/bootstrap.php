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
