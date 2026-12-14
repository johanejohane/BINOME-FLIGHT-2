<?php

use app\models\Order;
use app\utils\ListQuery;
use app\utils\Money;

/**
 * @var bool $isStaff
 * @var array<string, string> $periods
 * @var array{selected: string, label: string, from: string, to: string, typed_from: string|null, typed_to: string|null, error: string|null} $period
 * @var string $today
 * @var int $todayCount
 * @var int $pendingCount
 * @var array<string, array{orders: int, total_cents: int}> $summary
 * @var array<string, string> $statuses
 * @var array<int, string> $revenueStatuses
 * @var int $revenueCents
 * @var int $ordersInPeriod
 * @var int $totalCents
 * @var string $granularityLabel
 * @var array<int, array{key: string, short: string, label: string, orders: int, revenue_cents: int}> $series
 * @var string|null $chart  SVG déjà construit et échappé par LineChart
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$date = static function (string $iso): string {
    return (new DateTimeImmutable($iso))->format('d/m/Y');
};

$from = $period['from'];
$to = $period['to'];

// Liens vers les listes : les mêmes filtres que ceux du tableau de bord,
// pour retrouver exactement les mêmes nombres dans la liste.
$periodParams = ['date_from' => $from, 'date_to' => $to];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tableau de bord</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Tableau de bord']]) ?>

        <h1><?= $isStaff ? 'Tableau de bord' : 'Mon tableau de bord' ?></h1>

        <p>
            <a href="<?= $e(\app\utils\ListContext::url('orders', '/orders')) ?>">Liste des commandes</a>
        </p>

        <p>
            <?= $isStaff
                ? 'Ces chiffres portent sur toutes les commandes.'
                : 'Ces chiffres portent sur vos commandes.' ?>
        </p>

        <h2>Aujourd'hui</h2>

        <section aria-label="Indicateurs du jour">
            <p>
                Commandes du jour (<?= $e($date($today)) ?>) :
                <strong><?= $todayCount ?></strong>
                <?php if ($todayCount > 0): ?>
                    —
                    <a href="<?= $e(ListQuery::url('/orders', ['date_from' => $today, 'date_to' => $today])) ?>">Voir ces commandes</a>
                <?php endif; ?>
            </p>

            <p>
                Commandes en attente de livraison (validées, toutes dates) :
                <strong><?= $pendingCount ?></strong>
                <?php if ($pendingCount > 0): ?>
                    —
                    <a href="<?= $e(ListQuery::url('/orders', ['status' => 'validated'])) ?>">Voir ces commandes</a>
                <?php endif; ?>
            </p>
        </section>

        <h2>Période</h2>

        <?php if ($period['error'] !== null): ?>
            <p role="alert">
                Erreur : <?= $e($period['error']) ?>
                La période par défaut (<?= $e($period['label']) ?>) est affichée.
            </p>
        <?php endif; ?>

        <form action="/dashboard" method="GET">

            <div>
                <label for="period">Période affichée</label>
                <select id="period" name="period">
                    <?php foreach ($periods as $key => $label): ?>
                        <option
                            value="<?= $e($key) ?>"
                            <?= $key === $period['selected'] ? 'selected' : '' ?>
                        >
                            <?= $e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="date_from">Du (période personnalisée)</label>
                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    value="<?= $e($period['typed_from']) ?>"
                    <?= $period['error'] !== null ? 'aria-invalid="true" aria-describedby="period-error"' : '' ?>
                >
            </div>

            <div>
                <label for="date_to">Au (inclus)</label>
                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    value="<?= $e($period['typed_to']) ?>"
                    <?= $period['error'] !== null ? 'aria-invalid="true" aria-describedby="period-error"' : '' ?>
                >
            </div>

            <p id="period-error">
                Les dates ne sont utilisées que si « Période personnalisée » est choisie (366 jours maximum).
            </p>

            <button type="submit">Afficher</button>

        </form>

        <p>
            Période affichée : <strong><?= $e($period['label']) ?></strong>,
            du <?= $e($date($from)) ?> au <?= $e($date($to)) ?>.
        </p>

        <?php if ($ordersInPeriod === 0): ?>

            <p>
                Aucune commande n'a été créée sur cette période.
                Choisissez une période plus large ou
                <a href="/orders/new">créez une commande</a>.
            </p>

        <?php else: ?>

            <h2>Chiffre d'affaires</h2>

            <p>
                Chiffre d'affaires de la période :
                <strong><?= $e(Money::format($revenueCents)) ?></strong>
            </p>
            <p>
                Il compte les commandes
                <?= $e(implode(' et ', array_map(
                    static function (string $status): string {
                        return mb_strtolower(Order::label($status));
                    },
                    $revenueStatuses
                ))) ?>
                créées sur la période. Les brouillons et les commandes annulées n'en font pas partie.
            </p>

            <h2>Répartition par statut</h2>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <th>Statut</th>
                        <th>Commandes</th>
                        <th>Montant</th>
                        <th>Liste</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($statuses as $status => $label): ?>
                        <tr>
                            <td>
                                <?= $e($label) ?>
                                <?= in_array($status, $revenueStatuses, true) ? '(compté dans le chiffre d\'affaires)' : '' ?>
                            </td>
                            <td><?= $summary[$status]['orders'] ?></td>
                            <td><?= $e(Money::format($summary[$status]['total_cents'])) ?></td>
                            <td>
                                <?php if ($summary[$status]['orders'] > 0): ?>
                                    <a href="<?= $e(ListQuery::url('/orders', array_merge(['status' => $status], $periodParams))) ?>">Voir</a>
                                <?php else: ?>
                                    Aucune commande
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th>Toutes les commandes</th>
                        <th><?= $ordersInPeriod ?></th>
                        <th><?= $e(Money::format($totalCents)) ?></th>
                        <th>
                            <a href="<?= $e(ListQuery::url('/orders', $periodParams)) ?>">Voir</a>
                        </th>
                    </tr>
                </tfoot>

            </table>

            <h2>Évolution du chiffre d'affaires <?= $e($granularityLabel) ?></h2>

            <?php if ($chart === null): ?>

                <p>
                    Aucune commande validée ou livrée sur cette période : il n'y a pas
                    de chiffre d'affaires à représenter. Choisissez une période plus large.
                </p>

            <?php else: ?>

                <?= $chart ?>

                <h3>Données du graphique</h3>

                <table border="1" cellpadding="8">

                    <thead>
                        <tr>
                            <th>Période</th>
                            <th>Commandes</th>
                            <th>Chiffre d'affaires</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($series as $point): ?>
                            <tr>
                                <td><?= $e($point['label']) ?></td>
                                <td><?= (int) $point['orders'] ?></td>
                                <td><?= $e(Money::format((int) $point['revenue_cents'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>

            <?php endif; ?>

        <?php endif; ?>

    </main>

</body>

</html>