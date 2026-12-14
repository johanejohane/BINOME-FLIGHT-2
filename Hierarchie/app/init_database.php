<?php

declare(strict_types=1);

$database = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');

$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    throw new RuntimeException('Impossible de lire schema.sql.');
}

$database->exec($schema);

$columns = $database->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('deleted_at', $columns, true)) {
    $database->exec('ALTER TABLE users ADD COLUMN deleted_at TEXT DEFAULT NULL');
    $columns[] = 'deleted_at';
}

// Base créée avant la corbeille : on ajoute la colonne deleted_at à products si elle manque
$productColumns = $database->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('deleted_at', $productColumns, true)) {
    $database->exec('ALTER TABLE products ADD COLUMN deleted_at TEXT DEFAULT NULL');
}

$expectedUserColumns = [
    'id',
    'username',
    'hash_password',
    'email',
    'role',
    'jwt_token',
    'deleted_at'
];
if ($columns !== $expectedUserColumns) {
    throw new RuntimeException('La table users ne correspond pas au schéma attendu.');
}

foreach (['categories', 'products', 'orders', 'order_lines', 'audit_log'] as $table) {
    $exists = $database->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = '" . $table . "'"
    )->fetchColumn();

    if ((int) $exists !== 1) {
        throw new RuntimeException('La table ' . $table . ' est absente.');
    }
}

echo 'Base SQLite initialisée, tables users, categories, products, orders, order_lines et audit_log vérifiées.' . PHP_EOL;

$seed = file_get_contents(__DIR__ . '/seed.sql');
if ($seed === false) {
    throw new RuntimeException('Impossible de lire seed.sql.');
}

$database->exec($seed);

for ($i = 1; $i <= 30; $i++) {
    $username = 'user' . $i;
    $password = password_hash('Demo1234!', PASSWORD_DEFAULT);
    $email = 'user' . $i . '@example.com';
    $role = 'user';

    $stmt = $database->prepare('INSERT OR IGNORE INTO users (username, hash_password, email, role, jwt_token) VALUES (:username, :hash_password, :email, :role, :jwt_token)');
    $stmt->execute([
        ':username' => $username,
        ':hash_password' => $password,
        ':email' => $email,
        ':role' => $role,
        ':jwt_token' => '',
    ]);
}