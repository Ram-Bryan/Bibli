<?php

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/v1/EmpruntPresenterV1.php';
require_once __DIR__ . '/v1/EmpruntControllerV1.php';
require_once __DIR__ . '/v2/EmpruntPresenterV2.php';
require_once __DIR__ . '/v2/EmpruntControllerV2.php';

Flight::group('/api/v1', function () {
    Flight::route('GET /emprunts', [EmpruntControllerV1::class, 'lister']);
    Flight::route('GET /emprunts/@id', [EmpruntControllerV1::class, 'lire']);
    Flight::route('POST /emprunts', [EmpruntControllerV1::class, 'creer']);
    Flight::route('PUT /emprunts/@id', [EmpruntControllerV1::class, 'modifier']);
    Flight::route('DELETE /emprunts/@id', [EmpruntControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /emprunts', [EmpruntControllerV2::class, 'lister']);
    Flight::route('GET /emprunts/@id', [EmpruntControllerV2::class, 'lire']);
    Flight::route('POST /emprunts', [EmpruntControllerV2::class, 'creer']);
    Flight::route('PUT /emprunts/@id', [EmpruntControllerV2::class, 'modifier']);
    Flight::route('DELETE /emprunts/@id', [EmpruntControllerV2::class, 'supprimer']);
});
