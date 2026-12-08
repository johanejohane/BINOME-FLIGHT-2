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
if (!in_array('deleted_at', $columns, true)) {
    $database->exec('ALTER TABLE users ADD COLUMN deleted_at TEXT DEFAULT NULL');
    $columns[] = 'deleted_at';
}
if (array_slice($columns, 0, count($expectedColumns)) !== $expectedColumns || end($columns) !== 'deleted_at') {
    throw new RuntimeException('La table users ne correspond pas au schéma attendu.');
}

echo 'Base SQLite initialisée et table users vérifiée.' . PHP_EOL;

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
