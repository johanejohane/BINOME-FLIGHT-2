<?php
/**
 * @var bool $isStaff
 * @var string $currentUsername
 * @var array<int, array{id: int|string, username: string, email: string}> $customers
 * @var array{customer_id: string} $form
 * @var array<string, string> $errors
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

    <title>Créer une commande</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Commandes', \app\utils\ListContext::url('orders', '/orders')], ['Nouvelle commande']]) ?>

        <h1>Créer une commande</h1>

        <p>
            <a href="<?= $e(\app\utils\ListContext::url('orders', '/orders')) ?>">Annuler et revenir à la liste des commandes</a>
        </p>

        <?php if ($errors !== []): ?>
            <p role="alert">
                Le formulaire contient des erreurs : corrigez les champs signalés.
            </p>
        <?php endif; ?>

        <form action="/orders" method="POST">

            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

            <?php if ($isStaff): ?>

                <div>
                    <label for="customer_id">Client</label>
                    <select
                        id="customer_id"
                        name="customer_id"
                        <?= isset($errors['customer_id']) ? 'aria-invalid="true" aria-describedby="customer_id-error"' : '' ?>
                        required
                    >
                        <option value="">-- Choisir un client --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option
                                value="<?= (int) $customer['id'] ?>"
                                <?= (string) $customer['id'] === $form['customer_id'] ? 'selected' : '' ?>
                            >
                                <?= $e($customer['username']) ?> (<?= $e($customer['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['customer_id'])): ?>
                        <p id="customer_id-error" role="alert">Erreur : <?= $e($errors['customer_id']) ?></p>
                    <?php endif; ?>
                </div>

            <?php else: ?>

                <p>
                    Cette commande sera créée à votre nom :
                    <strong><?= $e($currentUsername) ?></strong>.
                </p>

            <?php endif; ?>

            <p>
                La commande est d'abord un brouillon : vous ajouterez les produits à l'étape suivante.
            </p>

            <button type="submit">Créer la commande</button>

        </form>

    </main>

</body>

</html>