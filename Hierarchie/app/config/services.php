<?php

use flight\Engine;
use flight\database\PdoWrapper;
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

// Chemin correct : app/database.sqlite
$databasePath = __DIR__
    . DIRECTORY_SEPARATOR . '..'
    . DIRECTORY_SEPARATOR . 'database.sqlite';

$databasePath = realpath($databasePath) ?: $databasePath;

if (!is_file($databasePath)) {
    throw new RuntimeException(
        'Base SQLite introuvable : ' . $databasePath
    );
}

/*
|--------------------------------------------------------------------------
| Enregistrement du service db dans FlightPHP
|--------------------------------------------------------------------------
*/

$app->register(
    'db',
    PdoWrapper::class,
    [
        'sqlite:' . $databasePath,
        null,
        null,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    ],
     // SQLite n'applique les clés étrangères que si on les active
    // à chaque connexion.
    static function (PdoWrapper $db): void {
        $db->exec('PRAGMA foreign_keys = ON');
    }
);