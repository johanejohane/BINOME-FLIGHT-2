<?php

/**
 * @var string $username
 * @var string $role
 * @var string $csrfToken
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Accueil</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body>

    <main>

        <h1>
            Bienvenue,
            <?= htmlspecialchars(
                $username,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </h1>

        <p>
            Vous êtes connecté.
        </p>

        <p>
            <a href="/profile">Modifier mon profil et mon mot de passe</a>
        </p>

        <p>
            Votre rôle :
            <strong>
                <?= htmlspecialchars(
                    $role,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </strong>
        </p>

        <p>
            <a href="/products">
                Produits
            </a>
        </p>

        <p>
            <a href="/orders">
                Commandes
            </a>
        </p>

        <p>
            <a href="/dashboard">
                Tableau de bord
            </a>
        </p>

        <?php if (
            in_array(
                $role,
                ['manager', 'admin'],
                true
            )
        ): ?>

            <p>
                <a href="/users">
                    Gestion des utilisateurs
                </a>
            </p>

            <p>
                <a href="/trash">
                    Corbeille
                </a>
            </p>

        <?php endif; ?>

        <?php if ($role === 'admin'): ?>

            <p>
                <a href="/audit">
                    Journal des actions
                </a>
            </p>

        <?php endif; ?>

        <form action="/logout" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

            <button type="submit">
                Se déconnecter
            </button>

        </form>

    </main>

</body>

</html>