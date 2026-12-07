
<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;
use Flight;
$ds = DIRECTORY_SEPARATOR;

/*********************************************
 *         FlightPHP Service Setup
 *********************************************/

/*
|--------------------------------------------------------------------------
| Tracy Debugger
|--------------------------------------------------------------------------
*/
$app = Flight::app();
Debugger::enable();
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log';
Debugger::$strictMode = true;

if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
    (new TracyExtensionLoader($app));
}

/*
|--------------------------------------------------------------------------
| Connexion à la base SQLite
|--------------------------------------------------------------------------
*/

$dbPath = __DIR__
    . DIRECTORY_SEPARATOR . '..'
    . DIRECTORY_SEPARATOR . 'database'
    . DIRECTORY_SEPARATOR . 'database.sqlite';

if (!is_file($dbPath)) {
    throw new RuntimeException(
        'Base SQLite introuvable : ' . $dbPath
    );
}

/*
|--------------------------------------------------------------------------
| Enregistrement du service DB
|--------------------------------------------------------------------------
*/

$app->register(
    'db',
    PdoWrapper::class,
    [
        'sqlite:' . $dbPath,
        null,
        null,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    ]
);
