<?php

/**
 * @var array<int, array{id: int|string, name: string, deleted_at: string, category_name: string, has_orders: int|string}> $products
 * @var array<int, array{id: int|string, username: string, email: string, role: string, deleted_at: string, has_orders: int|string}> $users
 * @var bool $isAdmin
 * @var string|null $message
 * @var string|null $error
 * @var string $csrfToken
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Corbeille</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= $e(Flight::get('csp_nonce')) ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Corbeille']]) ?>

        <h1>Corbeille</h1>

        <p>
            Les éléments supprimés sont conservés ici. Vous pouvez les restaurer.
            <?php if ($isAdmin): ?>
                La suppression définitive est irréversible.
            <?php else: ?>
                Seul un administrateur peut supprimer définitivement.
            <?php endif; ?>
        </p>

        <?= \app\utils\Flash::html($message, $error) ?>

        <h2>Produits (<?= count($products) ?>)</h2>

        <?php if ($products === []): ?>

            <p>La corbeille ne contient aucun produit.</p>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Supprimé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= (int) $product['id'] ?></td>
                            <td><?= $e($product['name']) ?></td>
                            <td><?= $e($product['category_name']) ?></td>
                            <td><?= $e($product['deleted_at']) ?></td>
                            <td>
                                <form action="/trash/restore" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="type" value="product">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit">Restaurer</button>
                                </form>

                                <?php if ($isAdmin): ?>
                                    <?php if ((int) $product['has_orders'] === 1): ?>
                                        <p>Présent dans des commandes : suppression définitive impossible.</p>
                                    <?php else: ?>
                                        <form
                                            action="/trash/purge"
                                            method="POST"
                                            data-confirm="Supprimer définitivement ce produit ? Cette action est irréversible.">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="type" value="product">
                                            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                            <button type="submit">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

        <?php if ($isAdmin): ?>

            <h2>Utilisateurs (<?= count($users) ?>)</h2>

            <?php if ($users === []): ?>

                <p>La corbeille ne contient aucun utilisateur.</p>

            <?php else: ?>

                <table border="1" cellpadding="8">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom d'utilisateur</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Supprimé le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= (int) $user['id'] ?></td>
                                <td><?= $e($user['username']) ?></td>
                                <td><?= $e($user['email']) ?></td>
                                <td><?= $e($user['role']) ?></td>
                                <td><?= $e($user['deleted_at']) ?></td>
                                <td>
                                    <form action="/trash/restore" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="type" value="user">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <button type="submit">Restaurer</button>
                                    </form>

                                    <?php if ((int) $user['has_orders'] === 1): ?>
                                        <p>A des commandes : suppression définitive impossible.</p>
                                    <?php else: ?>
                                        <form
                                            action="/trash/purge"
                                            method="POST"
                                            data-confirm="Supprimer définitivement cet utilisateur ? Cette action est irréversible.">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="type" value="user">
                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                            <button type="submit">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        <?php endif; ?>

    </main>

</body>

</html>