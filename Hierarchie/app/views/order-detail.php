<?php

use app\models\Order;
use app\models\OrderLine;
use app\utils\Money;

/**
 * @var array{id: int|string, user_id: int|string, status: string, total_cents: int|string, created_at: string, updated_at: string, customer_name: string, customer_email: string} $order
 * @var array<int, array{id: int|string, product_id: int|string, quantity: int|string, unit_price_cents: int|string, line_total_cents: int|string, product_name: string}> $lines
 * @var array<int, array{id: int|string, name: string, price_cents: int|string}> $products
 * @var bool $isStaff
 * @var bool $canEdit
 * @var array{product_id: string, quantity: string} $form
 * @var array<string, string> $errors
 * @var string|null $message
 * @var string|null $error
 * @var string $csrfToken
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$orderId = (int) $order['id'];
$status = (string) $order['status'];
$base = '/orders/' . $orderId;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Commande n° <?= $orderId ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Commandes', \app\utils\ListContext::url('orders', '/orders')], ['Commande n° ' . $orderId]]) ?>

        <h1>Commande n° <?= $orderId ?></h1>

        <?= \app\utils\Flash::html(is_string($message) ? $message : null, is_string($error) ? $error : null) ?>

        <?php if ($errors !== []): ?>
            <p role="alert">
                Le formulaire contient des erreurs : corrigez les champs signalés.
            </p>
        <?php endif; ?>

        <dl>
            <dt>Client</dt>
            <dd><?= $e($order['customer_name']) ?> (<?= $e($order['customer_email']) ?>)</dd>

            <dt>Statut</dt>
            <dd><?= $e(Order::label($status)) ?></dd>

            <dt>Créée le</dt>
            <dd><?= $e($order['created_at']) ?></dd>

            <dt>Dernière modification</dt>
            <dd><?= $e($order['updated_at']) ?></dd>

            <dt>Total</dt>
            <dd><strong><?= $e(Money::format((int) $order['total_cents'])) ?></strong></dd>
        </dl>

        <h2>Lignes de la commande</h2>

        <?php if ($lines === []): ?>

            <p>
                Cette commande ne contient aucun produit.
                <?= $canEdit ? 'Utilisez le formulaire « Ajouter un produit » ci-dessous.' : '' ?>
            </p>

        <?php else: ?>

            <table border="1" cellpadding="8">

                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix unitaire</th>
                        <th>Quantité</th>
                        <th>Total de la ligne</th>
                        <?php if ($canEdit): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td><?= $e($line['product_name']) ?></td>
                            <td><?= $e(Money::format((int) $line['unit_price_cents'])) ?></td>

                            <?php if ($canEdit): ?>

                                <td>
                                    <form action="<?= $e($base . '/lines/' . (int) $line['id']) ?>" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input
                                            type="text"
                                            name="quantity"
                                            inputmode="numeric"
                                            maxlength="3"
                                            size="4"
                                            value="<?= (int) $line['quantity'] ?>"
                                            aria-label="Quantité pour <?= $e($line['product_name']) ?>"
                                            required
                                        >
                                        <button type="submit">Mettre à jour</button>
                                    </form>
                                </td>

                            <?php else: ?>

                                <td><?= (int) $line['quantity'] ?></td>

                            <?php endif; ?>

                            <td><?= $e(Money::format((int) $line['line_total_cents'])) ?></td>

                            <?php if ($canEdit): ?>
                                <td>
                                    <form action="<?= $e($base . '/lines/' . (int) $line['id'] . '/delete') ?>" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <button type="submit">Retirer</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="3">Total de la commande</th>
                        <th><?= $e(Money::format((int) $order['total_cents'])) ?></th>
                        <?php if ($canEdit): ?>
                            <th></th>
                        <?php endif; ?>
                    </tr>
                </tfoot>

            </table>

        <?php endif; ?>

        <?php if ($canEdit): ?>

            <h2>Ajouter un produit</h2>

            <form action="<?= $e($base . '/lines') ?>" method="POST">

                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

                <div>
                    <label for="product_id">Produit</label>
                    <select
                        id="product_id"
                        name="product_id"
                        <?= isset($errors['product_id']) ? 'aria-invalid="true" aria-describedby="product_id-error"' : '' ?>
                        required
                    >
                        <option value="">-- Choisir un produit --</option>
                        <?php foreach ($products as $product): ?>
                            <option
                                value="<?= (int) $product['id'] ?>"
                                <?= (string) $product['id'] === $form['product_id'] ? 'selected' : '' ?>
                            >
                                <?= $e($product['name']) ?> (<?= $e(Money::format((int) $product['price_cents'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['product_id'])): ?>
                        <p id="product_id-error" role="alert">Erreur : <?= $e($errors['product_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="quantity">Quantité (1 à <?= OrderLine::MAX_QUANTITY ?>)</label>
                    <input
                        type="text"
                        id="quantity"
                        name="quantity"
                        inputmode="numeric"
                        maxlength="3"
                        value="<?= $e($form['quantity']) ?>"
                        <?= isset($errors['quantity']) ? 'aria-invalid="true" aria-describedby="quantity-error"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['quantity'])): ?>
                        <p id="quantity-error" role="alert">Erreur : <?= $e($errors['quantity']) ?></p>
                    <?php endif; ?>
                </div>

                <button type="submit">Ajouter à la commande</button>

            </form>

        <?php else: ?>

            <p>
                Cette commande n'est plus modifiable (statut : <?= $e(Order::label($status)) ?>).
            </p>

        <?php endif; ?>

        <h2>Actions sur la commande</h2>

        <?php if ($status === 'draft'): ?>

            <?php if ($lines === []): ?>
                <p>Ajoutez au moins un produit pour pouvoir valider la commande.</p>
            <?php else: ?>
                <form action="<?= $e($base . '/validate') ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <button type="submit">Valider la commande</button>
                </form>
            <?php endif; ?>

        <?php endif; ?>

        <?php if ($isStaff && $status === 'validated'): ?>
            <form action="<?= $e($base . '/deliver') ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit">Marquer comme livrée</button>
            </form>
        <?php endif; ?>

        <?php if ($isStaff && in_array($status, ['draft', 'validated'], true)): ?>
            <form action="<?= $e($base . '/cancel') ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit">Annuler la commande</button>
            </form>
        <?php endif; ?>

        <?php if (
            $status === 'delivered'
            || $status === 'cancelled'
            || (!$isStaff && $status === 'validated')
        ): ?>
            <p>Aucune action disponible pour cette commande.</p>
        <?php endif; ?>

    </main>

</body>

</html>