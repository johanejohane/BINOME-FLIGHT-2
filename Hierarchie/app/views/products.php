<?php

use app\utils\Money;

/**
 * @var array<int, array{id: int|string, name: string, price_cents: int|string, stock: int|string, category_name: string}> $products
 * @var string $role
 * @var string|null $message
 * @var int $page
 * @var int $totalPages
 * @var int $total
 * @var int $first
 * @var int $last
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$canWrite = in_array($role, ['manager', 'admin'], true);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Produits</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

    <main>

        <h1>Produits</h1>

        <p>
            <a href="/home">Retour à l'accueil</a>
        </p>

        <?php if ($canWrite): ?>
            <p>
                <a href="/products/new">Créer un produit</a>
            </p>
        <?php endif; ?>

        <?php if (is_string($message)): ?>
            <p role="status"><?= $e($message) ?></p>
        <?php endif; ?>

        <p>
            <?php if ($total === 0): ?>
                Aucun produit pour le moment.
            <?php else: ?>
                Affichage de <?= $first ?> à <?= $last ?> sur <?= $total ?> produits.
            <?php endif; ?>
        </p>

        <?php if ($total > 0): ?>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= (int) $product['id'] ?></td>
                            <td><?= $e($product['name']) ?></td>
                            <td><?= $e($product['category_name']) ?></td>
                            <td><?= $e(Money::format((int) $product['price_cents'])) ?></td>
                            <td><?= (int) $product['stock'] ?></td>
                            <td>
                                <a href="/products/<?= (int) $product['id'] ?>">Détail</a>
                                <?php if ($canWrite): ?>
                                    <a href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        <?php endif; ?>

        <?php if ($totalPages > 1): ?>

            <nav aria-label="Pagination">

                <?php if ($page > 1): ?>
                    <a href="/products?page=<?= $page - 1 ?>">Précédent</a>
                <?php endif; ?>

                <span>Page <?= $page ?> / <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="/products?page=<?= $page + 1 ?>">Suivant</a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </main>

</body>

</html>