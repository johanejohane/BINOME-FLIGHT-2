<?php

declare(strict_types=1);

$database = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    throw new RuntimeException('Impossible de lire schema.sql.');
}

$database->exec($schema);

$columns = $database->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
$expectedColumns = ['id', 'username', 'hash_password', 'email', 'role', 'jwt_token'];
if ($columns !== $expectedColumns) {
    throw new RuntimeException('La table users ne correspond pas au schéma attendu.');
}

echo 'Base SQLite initialisée et table users vérifiée.' . PHP_EOL;
