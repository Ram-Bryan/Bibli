<?php
require_once __DIR__ . '/../vendor/autoload.php';

session_start();

require_once __DIR__ . '/../app/bootstrap.php';

Flight::before('start', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        Csrf::verifier();
    }
});

Flight::map('notFound', function () {
    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($chemin) && ($chemin === '/api' || strpos($chemin, '/api/') === 0)) {
        Reponse::erreur('Ressource introuvable', 404);
        return;
    }

    Flight::response()->status(404);
    Vue::afficher('errors/404', array(), 'Page introuvable');
});

Flight::map('error', function ($exception) {
    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($chemin) && ($chemin === '/api' || strpos($chemin, '/api/') === 0)) {
        Reponse::erreur('Erreur serveur', 500);
        return;
    }

    Flight::response()->status(500);
    Vue::afficher('errors/500', array(
        'detail' => APP_DEBUG ? $exception->getMessage() : null,
    ), 'Erreur serveur');
});

Flight::start();
