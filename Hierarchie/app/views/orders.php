<?php

use app\models\Order;
use app\utils\ListQuery;
use app\utils\Money;

/**
 * @var array<int, array{id: int|string, status: string, total_cents: int|string, created_at: string, customer_name: string, line_count: int|string}> $orders
 * @var bool $isStaff
 * @var int $sum
 * @var array<string, string> $statuses
 * @var string|null $message
 * @var string|null $error
 * @var array{q: string, status: string, date_from: string|null, date_to: string|null, sort: string, dir: string} $query
 * @var array<string, mixed> $defaults
 * @var bool $hasFilters
 * @var string|null $dateError
 * @var int $page
 * @var int $totalPages
 * @var int $total
 * @var int $first
 * @var int $last
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$path = '/orders';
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

    <title>Commandes</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="/js/list-filters.js" nonce="<?= $e(Flight::get('csp_nonce')) ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Commandes']]) ?>

        <h1><?= $isStaff ? 'Commandes' : 'Mes commandes' ?></h1>

        <p>
            <a href="/orders/new">Créer une commande</a>
        </p>

        <?= \app\utils\Flash::html(is_string($message) ? $message : null, is_string($error) ? $error : null) ?>

        <?php if ($total > 0 || $hasFilters || $dateError !== null): ?>

            <form action="<?= $e($path) ?>" method="GET" data-live-filter>

                <div>
                    <label for="q">
                        Rechercher (<?= $isStaff ? 'n° de commande, nom ou e-mail du client' : 'n° de commande' ?>)
                    </label>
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
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <option value="">Tous les statuts</option>
                        <?php foreach ($statuses as $value => $label): ?>
                            <option
                                value="<?= $e($value) ?>"
                                <?= $value === $query['status'] ? 'selected' : '' ?>
                            >
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="date_from">Créée à partir du</label>
                    <input
                        type="date"
                        id="date_from"
                        name="date_from"
                        value="<?= $e($query['date_from']) ?>"
                    >
                </div>

                <div>
                    <label for="date_to">Créée jusqu'au (inclus)</label>
                    <input
                        type="date"
                        id="date_to"
                        name="date_to"
                        value="<?= $e($query['date_to']) ?>"
                        <?= $dateError !== null ? 'aria-invalid="true" aria-describedby="date_to-error"' : '' ?>
                    >
                    <?php if ($dateError !== null): ?>
                        <p id="date_to-error" role="alert">Erreur : <?= $e($dateError) ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($sort !== $defaults['sort'] || $dir !== $defaults['dir']): ?>
                    <input type="hidden" name="sort" value="<?= $e($sort) ?>">
                    <input type="hidden" name="dir" value="<?= $e($dir) ?>">
                <?php endif; ?>

                <button type="submit">Filtrer</button>

                <?php if ($hasFilters || $query['date_from'] !== null || $query['date_to'] !== null): ?>
                    <a href="<?= $e($resetUrl) ?>">Effacer les filtres</a>
                <?php endif; ?>

            </form>

        <?php endif; ?>

        <p aria-live="polite">
            <?php if ($total === 0 && ($hasFilters || $dateError !== null)): ?>
                Aucune commande ne correspond à votre recherche.
                Modifiez les critères ou <a href="<?= $e($resetUrl) ?>">effacez les filtres</a>.
            <?php elseif ($total === 0): ?>
                Aucune commande pour le moment. Cliquez sur « Créer une commande » pour commencer.
            <?php else: ?>
                Affichage de <?= $first ?> à <?= $last ?> sur <?= $total ?> commandes<?= $hasFilters ? ' correspondant à votre recherche' : '' ?>.
            <?php endif; ?>
        </p>

        <?php if ($total > 0): ?>
            <p>
                Montant cumulé des commandes correspondantes (toutes pages) :
                <strong><?= $e(Money::format($sum)) ?></strong>
            </p>
        <?php endif; ?>

        <?php if ($total > 0): ?>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <?= ListQuery::sortHeader('N°', 'id', $path, $query, $defaults, $sort, $dir) ?>
                        <?php if ($isStaff): ?>
                            <?= ListQuery::sortHeader('Client', 'customer', $path, $query, $defaults, $sort, $dir) ?>
                        <?php endif; ?>
                        <?= ListQuery::sortHeader('Statut', 'status', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Lignes', 'lines', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Total', 'total', $path, $query, $defaults, $sort, $dir) ?>
                        <?= ListQuery::sortHeader('Créée le', 'date', $path, $query, $defaults, $sort, $dir) ?>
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