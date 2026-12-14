<?php

use app\utils\Money;

/**
 * @var array{id: int|string, name: string, description: string, price_cents: int|string, stock: int|string, category_id: int|string, created_at: string, category_name: string} $product
 * @var string $role
 * @var string|null $message
 * @var string $csrfToken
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

    <title>Produit : <?= $e($product['name']) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Produits', \app\utils\ListContext::url('products', '/products')], [(string) $product['name']]]) ?>

        <h1><?= $e($product['name']) ?></h1>

        <?= \app\utils\Flash::html(is_string($message) ? $message : null) ?>

        <dl>
            <dt>Catégorie</dt>
            <dd><?= $e($product['category_name']) ?></dd>

            <dt>Description</dt>
            <dd>
                <?= $product['description'] === ''
                    ? 'Aucune description.'
                    : $e($product['description']) ?>
            </dd>

            <dt>Prix</dt>
            <dd><?= $e(Money::format((int) $product['price_cents'])) ?></dd>

            <dt>Stock</dt>
            <dd>
                <?= (int) $product['stock'] ?>
                <?php if ((int) $product['stock'] === 0): ?>
                    (rupture de stock)
                <?php endif; ?>
            </dd>

            <dt>Créé le</dt>
            <dd><?= $e($product['created_at']) ?></dd>
        </dl>

        <?php if ($canWrite): ?>
            <p>
                <a href="/products/<?= (int) $product['id'] ?>/edit">Modifier ce produit</a>
            </p>

            <form
                action="/products/<?= (int) $product['id'] ?>/delete"
                method="POST"
                data-confirm="Mettre ce produit à la corbeille ? Vous pourrez le restaurer.">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit">Mettre à la corbeille</button>
            </form>
        <?php endif; ?>

    </main>

</body>

</html>