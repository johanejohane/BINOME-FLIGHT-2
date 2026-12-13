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
// Mode développement UNIQUEMENT si la variable d'environnement APP_DEBUG vaut 1
// (ex. : APP_DEBUG=1 php -S localhost:8000 -t public). Sinon, mode production :
// aucune trace technique n'est affichée à l'utilisateur, l'erreur est écrite dans app/log/.
$debug = getenv('APP_DEBUG') === '1';

// Toutes les erreurs PHP sont détectées, mais affichées seulement en mode développement
error_reporting(E_ALL);

ini_set('display_errors', $debug ? '1' : '0');

ini_set('display_startup_errors', $debug ? '1' : '0');

$logDirectory = __DIR__
    . DIRECTORY_SEPARATOR . '..'
    . DIRECTORY_SEPARATOR . 'log';

if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0775, true);
}

// Tracy : premier paramètre true = production, false = développement
Debugger::enable(!$debug, $logDirectory);

Debugger::$logDirectory = $logDirectory;

// Page simple (sans détail technique) affichée en production lors d'une erreur inattendue
Debugger::$errorTemplate = __DIR__
    . DIRECTORY_SEPARATOR . '..'
    . DIRECTORY_SEPARATOR . 'views'
    . DIRECTORY_SEPARATOR . 'error-500.php';

Debugger::$strictMode = $debug;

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