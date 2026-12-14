<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Jeu de données volumineux pour tester le tri, la recherche et les filtres.
|
| Usage (en ligne de commande, depuis la racine du projet) :
|
|   cp app/database.sqlite app/database.backup.sqlite     (sauvegarde !)
|   php app/seed_large.php                                 (10 000 commandes, 2 000 produits)
|   php app/seed_large.php --orders=100000 --products=5000
|
| Pour revenir à la base d'origine :
|
|   cp app/database.backup.sqlite app/database.sqlite
|
| Les données sont aléatoires mais reproductibles (graine fixe) et cohérentes :
| prix unitaire copié depuis le produit, total = somme des lignes.
|--------------------------------------------------------------------------
*/

if (PHP_SAPI !== 'cli') {
    exit('Ce script se lance uniquement en ligne de commande.' . PHP_EOL);
}

$options = getopt('', ['orders::', 'products::']);

$orderCount = isset($options['orders']) ? max(0, (int) $options['orders']) : 10000;
$productCount = isset($options['products']) ? max(0, (int) $options['products']) : 2000;

$db = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

mt_srand(42);

$start = microtime(true);

$categoryIds = $db->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN);
$userIds = $db->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);

if ($categoryIds === [] || $userIds === []) {
    exit('Lancez d\'abord php app/init_database.php (catégories ou utilisateurs absents).' . PHP_EOL);
}

$db->beginTransaction();

/* ---------- Produits ---------- */

$insertProduct = $db->prepare(
    'INSERT INTO products (name, description, price_cents, stock, category_id)
     VALUES (:name, :description, :price, :stock, :category)'
);

$adjectives = ['Premium', 'Standard', 'Éco', 'Pro', 'Mini', 'Maxi', 'Classique', 'Léger'];
$nouns = ['Stylo', 'Cahier', 'Classeur', 'Agrafeuse', 'Règle', 'Gomme', 'Feutre', 'Carnet', 'Trousse', 'Colle'];

for ($i = 1; $i <= $productCount; $i++) {
    $name = $nouns[mt_rand(0, count($nouns) - 1)]
        . ' ' . $adjectives[mt_rand(0, count($adjectives) - 1)]
        . ' ' . $i;

    $insertProduct->execute([
        ':name' => $name,
        ':description' => 'Produit de test numéro ' . $i . '.',
        ':price' => mt_rand(50, 50000),
        ':stock' => mt_rand(0, 500),
        ':category' => $categoryIds[mt_rand(0, count($categoryIds) - 1)],
    ]);
}

/* ---------- Commandes et lignes ---------- */

$products = $db->query('SELECT id, price_cents FROM products')->fetchAll(PDO::FETCH_ASSOC);
$productTotal = count($products);

$statuses = ['draft', 'validated', 'validated', 'delivered', 'delivered', 'delivered', 'cancelled'];

$insertOrder = $db->prepare(
    'INSERT INTO orders (user_id, status, total_cents, created_at, updated_at)
     VALUES (:user, :status, :total, :created, :created)'
);
$insertLine = $db->prepare(
    'INSERT INTO order_lines (order_id, product_id, quantity, unit_price_cents)
     VALUES (:order, :product, :quantity, :price)'
);

for ($i = 1; $i <= $orderCount && $productTotal > 0; $i++) {
    // 1 à 5 produits distincts par commande (un produit n'apparaît qu'une fois)
    $lineCount = min(mt_rand(1, 5), $productTotal);
    $picked = [];
    while (count($picked) < $lineCount) {
        $picked[mt_rand(0, $productTotal - 1)] = true;
    }

    $lines = [];
    $total = 0;
    foreach (array_keys($picked) as $index) {
        $quantity = mt_rand(1, 20);
        $price = (int) $products[$index]['price_cents'];
        $total += $quantity * $price;
        $lines[] = [(int) $products[$index]['id'], $quantity, $price];
    }

    $insertOrder->execute([
        ':user' => $userIds[mt_rand(0, count($userIds) - 1)],
        ':status' => $statuses[mt_rand(0, count($statuses) - 1)],
        ':total' => $total,
        // date aléatoire dans l'année écoulée
        ':created' => gmdate('Y-m-d H:i:s', time() - mt_rand(0, 365 * 86400)),
    ]);
    $orderId = (int) $db->lastInsertId();

    foreach ($lines as [$productId, $quantity, $price]) {
        $insertLine->execute([
            ':order' => $orderId,
            ':product' => $productId,
            ':quantity' => $quantity,
            ':price' => $price,
        ]);
    }
}

$db->commit();

printf(
    "Terminé en %.1f s : %d produits ajoutés, %d commandes ajoutées.\n",
    microtime(true) - $start,
    $productCount,
    $orderCount
);
printf(
    "Base : %d produits, %d commandes, %d lignes.\n",
    (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    (int) $db->query('SELECT COUNT(*) FROM order_lines')->fetchColumn()
);