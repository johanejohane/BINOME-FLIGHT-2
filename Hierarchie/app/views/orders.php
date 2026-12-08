<?php

use app\models\Order;
use app\utils\Money;

/**
 * @var array<int, array{id: int|string, status: string, total_cents: int|string, created_at: string, customer_name: string, line_count: int|string}> $orders
 * @var bool $isStaff
 * @var string|null $message
 * @var string|null $error
 * @var int $page
 * @var int $totalPages
 * @var int $total
 * @var int $first
 * @var int $last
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

    <title>Commandes</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

    <main>

        <h1><?= $isStaff ? 'Commandes' : 'Mes commandes' ?></h1>

        <p>
            <a href="/home">Retour à l'accueil</a>
        </p>

        <p>
            <a href="/orders/new">Créer une commande</a>
        </p>

        <?php if (is_string($message)): ?>
            <p role="status"><?= $e($message) ?></p>
        <?php endif; ?>

        <?php if (is_string($error)): ?>
            <p role="alert">Erreur : <?= $e($error) ?></p>
        <?php endif; ?>

        <p>
            <?php if ($total === 0): ?>
                Aucune commande pour le moment. Cliquez sur « Créer une commande » pour commencer.
            <?php else: ?>
                Affichage de <?= $first ?> à <?= $last ?> sur <?= $total ?> commandes.
            <?php endif; ?>
        </p>

        <?php if ($total > 0): ?>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <th>N°</th>
                        <?php if ($isStaff): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Statut</th>
                        <th>Lignes</th>
                        <th>Total</th>
                        <th>Créée le</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= (int) $order['id'] ?></td>
                            <?php if ($isStaff): ?>
                                <td><?= $e($order['customer_name']) ?></td>
                            <?php endif; ?>
                            <td><?= $e(Order::label((string) $order['status'])) ?></td>
                            <td><?= (int) $order['line_count'] ?></td>
                            <td><?= $e(Money::format((int) $order['total_cents'])) ?></td>
                            <td><?= $e($order['created_at']) ?></td>
                            <td>
                                <a href="/orders/<?= (int) $order['id'] ?>">Détail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        <?php endif; ?>

        <?php if ($totalPages > 1): ?>

            <nav aria-label="Pagination">

                <?php if ($page > 1): ?>
                    <a href="/orders?page=<?= $page - 1 ?>">Précédent</a>
                <?php endif; ?>

                <span>Page <?= $page ?> / <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="/orders?page=<?= $page + 1 ?>">Suivant</a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </main>

</body>

</html>