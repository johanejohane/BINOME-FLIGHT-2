<?php

use app\api\v1\CommandeControllerV1;
use flight\net\Router;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
});
