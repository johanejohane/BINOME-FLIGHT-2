<?php

use app\api\DeprecationMiddleware;
use app\api\v1\CommandeControllerV1;
use app\api\v2\CommandeControllerV2;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [DeprecationMiddleware::class]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
});
