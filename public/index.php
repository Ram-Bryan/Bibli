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
    Flight::json(array('data' => null, 'error' => array('message' => 'Ressource introuvable.')), 404);
});

Flight::map('error', function ($exception) {
    http_response_code(500);
    $message = APP_DEBUG ? $exception->getMessage() : 'Une erreur est survenue.';
    Flight::json(array('data' => null, 'error' => array('message' => $message)), 500);
});

Flight::start();
