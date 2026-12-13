<?php
/**
 * @var string[] $errors
 * @var array{username: string, email: string} $form
 * @var string $csrfToken
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Créer un utilisateur</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Utilisateurs', \app\utils\ListContext::url('users', '/users')], ['Nouvel utilisateur']]) ?>

        <h1>Créer un utilisateur</h1>

        <?php if (!empty($errors)): ?>

            <div role="alert">

                <h2><span aria-hidden="true">✖</span> Erreurs :</h2>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <form action="/users" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <div>

                <label for="username">
                    Nom d'utilisateur
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    minlength="3"
                    maxlength="32"
                    value="<?= htmlspecialchars(
                        $form['username'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

            </div>

            <div>

                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars(
                        $form['email'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

            </div>

            <div>

                <label for="password">
                    Mot de passe
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    required
                >

            </div>

            <button type="submit">
                Créer l'utilisateur
            </button>

        </form>

    </main>

</body>

</html>