<?php
/**
 * @var int|null $productId
 * @var array{name: string, description: string, price: string, stock: string, category_id: string} $form
 * @var array<string, string> $errors
 * @var array<int, array{id: int|string, name: string}> $categories
 * @var string $csrfToken
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$isEdit = $productId !== null;
$title = $isEdit ? 'Modifier un produit' : 'Créer un produit';
$action = $isEdit ? '/products/' . $productId : '/products';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $e($title) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?php
        $crumbs = [
            ['Accueil', '/home'],
            ['Produits', \app\utils\ListContext::url('products', '/products')],
        ];

        if ($isEdit) {
            $crumbs[] = ['Produit n° ' . $productId, '/products/' . $productId];
            $crumbs[] = ['Modifier'];
        } else {
            $crumbs[] = ['Nouveau produit'];
        }
        ?>
        <?= \app\utils\Breadcrumb::render($crumbs) ?>

        <h1><?= $e($title) ?></h1>

        <p>
            <a href="<?= $isEdit ? '/products/' . $productId : '/products' ?>">
                Annuler et revenir en arrière
            </a>
        </p>

        <?php if ($errors !== []): ?>
            <p role="alert">
                Le formulaire contient des erreurs : corrigez les champs signalés.
            </p>
        <?php endif; ?>

        <form action="<?= $e($action) ?>" method="POST">

            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

            <div>
                <label for="name">Nom</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="100"
                    value="<?= $e($form['name']) ?>"
                    <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>
                    required
                >
                <?php if (isset($errors['name'])): ?>
                    <p id="name-error" role="alert">Erreur : <?= $e($errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="description">Description (facultative)</label>
                <textarea
                    id="description"
                    name="description"
                    maxlength="500"
                    rows="4"
                    <?= isset($errors['description']) ? 'aria-invalid="true" aria-describedby="description-error"' : '' ?>
                ><?= $e($form['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <p id="description-error" role="alert">Erreur : <?= $e($errors['description']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="price">Prix</label>
                <input
                    type="text"
                    id="price"
                    name="price"
                    inputmode="decimal"
                    value="<?= $e($form['price']) ?>"
                    <?= isset($errors['price']) ? 'aria-invalid="true" aria-describedby="price-error"' : '' ?>
                    required
                >
                <?php if (isset($errors['price'])): ?>
                    <p id="price-error" role="alert">Erreur : <?= $e($errors['price']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="stock">Stock</label>
                <input
                    type="text"
                    id="stock"
                    name="stock"
                    inputmode="numeric"
                    value="<?= $e($form['stock']) ?>"
                    <?= isset($errors['stock']) ? 'aria-invalid="true" aria-describedby="stock-error"' : '' ?>
                    required
                >
                <?php if (isset($errors['stock'])): ?>
                    <p id="stock-error" role="alert">Erreur : <?= $e($errors['stock']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="category_id">Catégorie</label>
                <select
                    id="category_id"
                    name="category_id"
                    <?= isset($errors['category_id']) ? 'aria-invalid="true" aria-describedby="category_id-error"' : '' ?>
                    required
                >
                    <option value="">-- Choisir une catégorie --</option>
                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= (int) $category['id'] ?>"
                            <?= (string) $category['id'] === $form['category_id'] ? 'selected' : '' ?>
                        >
                            <?= $e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?>
                    <p id="category_id-error" role="alert">Erreur : <?= $e($errors['category_id']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit">
                <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?>
            </button>

        </form>

    </main>

</body>

</html>