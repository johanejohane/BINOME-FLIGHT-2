<?php

use app\utils\ListQuery;
use app\utils\Money;

/**
 * @var array<int, array{id: int|string, name: string, price_cents: int|string, stock: int|string, category_name: string}> $products
 * @var array<int, array{id: int|string, name: string}> $categories
 * @var string $role
 * @var string|null $message
 * @var array{q: string, category_id: int|null, sort: string, dir: string} $query
 * @var array<string, mixed> $defaults
 * @var bool $hasFilters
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

$path = '/products';
$sort = $query['sort'];
$dir = $query['dir'];

// Adresse de la liste sans filtre (le tri en cours est conservé)
$resetUrl = ListQuery::url($path, ['sort' => $sort, 'dir' => $dir], $defaults);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Produits</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="/js/list-filters.js" nonce="<?= $e(Flight::get('csp_nonce')) ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Produits']]) ?>

        <h1>Produits</h1>

        <?php if ($canWrite): ?>
            <p>
                <a href="/products/new">Créer un produit</a>
            </p>
        <?php endif; ?>

        <?= \app\utils\Flash::html(is_string($message) ? $message : null) ?>

        <?php if ($total > 0 || $hasFilters): ?>

            <form action="<?= $e($path) ?>" method="GET" data-live-filter>

                <div>
                    <label for="q">Rechercher (nom ou description)</label>
                    <input
                        type="search"
                        id="q"
                        name="q"
                        maxlength="100"
                        autocomplete="off"
                        value="<?= $e($query['q']) ?>"
                    >
                </div>

                <div>
                    <label for="category_id">Catégorie</label>
                    <select id="category_id" name="category_id">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= (string) $category['id'] === (string) $query['category_id'] ? 'selected' : '' ?>
                            >
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($sort !== $defaults['sort'] || $dir !== $defaults['dir']): ?>
                    <input type="hidden" name="sort" value="<?= $e($sort) ?>">
                    <input type="hidden" name="dir" value="<?= $e($dir) ?>">
                <?php endif; ?>

                <button type="submit">Filtrer</button>

                <?php if ($hasFilters): ?>
                    <a href="<?= $e($resetUrl) ?>">Effacer les filtres</a>
                <?php endif; ?>

            </form>

        <?php endif; ?>

        <p aria-live="polite">
            <?php if ($total === 0 && $hasFilters): ?>
                Aucun produit ne correspond à votre recherche.
                Modifiez les critères ou <a href="<?= $e($resetUrl) ?>">effacez les filtres</a>.
            <?php elseif ($total === 0): ?>
                Aucun produit pour le moment.
            <?php else: ?>
                Affichage de <?= $first ?> à <?= $last ?> sur <?= $total ?> produits<?= $hasFilters ? ' correspondant à votre recherche' : '' ?>.
            <?php endif; ?>
        </p>

        <?php if ($total > 0): ?>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <?= ListQuery::sortHeader('ID', 'id', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Nom', 'name', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Catégorie', 'category', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Prix', 'price', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Stock', 'stock', $path, $query, $defaults, $sort, $dir) ?>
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
                    <a href="<?= $e(ListQuery::url($path, array_merge($query, ['page' => $page - 1]), $defaults)) ?>">Précédent</a>
                <?php endif; ?>

                <span>Page <?= $page ?> / <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= $e(ListQuery::url($path, array_merge($query, ['page' => $page + 1]), $defaults)) ?>">Suivant</a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </main>

</body>

</html>