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
    http_response_code(404);
    Vue::afficher('errors/404', array(), 'Page introuvable');
});

Flight::map('error', function ($exception) {
    http_response_code(500);
    Vue::afficher('errors/500', array(
        'detail' => APP_DEBUG ? $exception->getMessage() : null,
    ), 'Erreur serveur');
});

Flight::start();
