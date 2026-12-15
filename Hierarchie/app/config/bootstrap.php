<?php

declare(strict_types=1);

$ds = DIRECTORY_SEPARATOR;

/*
|--------------------------------------------------------------------------
| Chargement de Composer
|--------------------------------------------------------------------------
*/

require(
    __DIR__
    . $ds . '..'
    . $ds . '..'
    . $ds . 'vendor'
    . $ds . 'autoload.php'
);

/*
|--------------------------------------------------------------------------
| Vérification de la configuration
|--------------------------------------------------------------------------
*/

$configPath = __DIR__ . $ds . 'config.php';

if (!file_exists($configPath)) {
    Flight::halt(
        500,
        'Le fichier app/config/config.php est introuvable.'
    );
}

/*
|--------------------------------------------------------------------------
| Instance FlightPHP
|--------------------------------------------------------------------------
*/

$app = Flight::app();

/*
|--------------------------------------------------------------------------
| Chargement de la configuration
|--------------------------------------------------------------------------
*/

$config = require $configPath;

/*
|--------------------------------------------------------------------------
| Configuration des sessions
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {

    ini_set('session.use_strict_mode', '1');

    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Chargement des services
|--------------------------------------------------------------------------
*/

require __DIR__ . $ds . 'services.php';

/*
|--------------------------------------------------------------------------
| Chargement des routes
|--------------------------------------------------------------------------
*/

$router = $app->router();

require __DIR__ . $ds . 'routes.php';
require __DIR__ . $ds . '..' . $ds . 'api' . $ds . 'routes.php';

/*
|--------------------------------------------------------------------------
| Démarrage de FlightPHP
|--------------------------------------------------------------------------
*/

$app->start();