<?php
/**
 * @var string|null $error
 * @var string|null $message
 * @var string $csrfToken
 */
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <h1>Connexion</h1>

        <?= \app\utils\Flash::html($message ?? null, $error) ?>

        <form action="/login" method="POST">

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
                    autocomplete="username"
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
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit">
                Se connecter
            </button>

        </form>

    </main>

</body>

</html>