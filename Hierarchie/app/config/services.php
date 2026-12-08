<?php

use flight\Engine;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/** @var array $config */
/** @var Engine $app */

/*
|--------------------------------------------------------------------------
| Configuration Tracy
|--------------------------------------------------------------------------
*/
// Afficher toutes les erreurs PHP
error_reporting(E_ALL);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

Debugger::enable();

$logDirectory = __DIR__
    . DIRECTORY_SEPARATOR . '..'
    . DIRECTORY_SEPARATOR . 'log';

if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0775, true);
}

Debugger::$logDirectory = $logDirectory;

Debugger::$strictMode = true;

if (
    Debugger::$showBar === true
    && PHP_SAPI !== 'cli'
) {
    (new TracyExtensionLoader($app));
}

/*
|--------------------------------------------------------------------------
| Configuration SQLite
|--------------------------------------------------------------------------
*/

// $databasePath = $config['database']['file_path'] ?? null;

// if (!is_string($databasePath) || $databasePath === '') {
//     throw new RuntimeException(
//         'Le chemin SQLite database.file_path doit être défini dans config.php.'
//     );
// }

// $databasePath = realpath($databasePath) ?: $databasePath;

// if (!is_file($databasePath)) {
//     throw new RuntimeException(
//         'Base SQLite introuvable : ' . $databasePath
//     );
// }

// /*
// |--------------------------------------------------------------------------
// | Enregistrement du service db dans FlightPHP
// |--------------------------------------------------------------------------
// */

// $app->register(
//     'db',
//     SimplePdo::class,
//     [
//         'sqlite:' . $databasePath,
//         null,
//         null,
//         [
//             PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
//             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
//         ]
//     ]
// );
