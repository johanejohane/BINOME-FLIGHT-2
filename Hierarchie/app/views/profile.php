<?php

/**
 * @var array $form
 * @var string|null $profileError
 * @var string|null $passwordError
 * @var string|null $message
 * @var string $csrfToken
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <main>
        <nav aria-label="Fil d’Ariane">
            <ol>
                <li><a href="/home">Accueil</a></li>
                <li aria-current="page">Mon profil</li>
            </ol>
        </nav>

        <h1>Mon profil</h1>

        <?php if ($message !== null): ?>
            <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <section aria-labelledby="profile-heading">
            <h2 id="profile-heading">Nom et adresse email</h2>
            <?php if ($profileError !== null): ?>
                <p role="alert"><?= htmlspecialchars($profileError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form action="/profile" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="username">Nom d’utilisateur</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    minlength="3"
                    maxlength="32"
                    pattern="[a-zA-Z0-9_-]{3,32}"
                    value="<?= htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8') ?>"
                    required>

                <label for="email">Adresse email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>"
                    required>

                <button type="submit">Enregistrer le profil</button>
            </form>
        </section>

        <section aria-labelledby="password-heading">
            <h2 id="password-heading">Changer le mot de passe</h2>
            <?php if ($passwordError !== null): ?>
                <p role="alert"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form action="/profile/password" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="current-password">Mot de passe actuel</label>
                <input
                    id="current-password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required>

                <label for="new-password">Nouveau mot de passe</label>
                <input
                    id="new-password"
                    name="new_password"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    required>

                <label for="confirm-password">Confirmer le nouveau mot de passe</label>
                <input
                    id="confirm-password"
                    name="confirm_password"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    required>

                <button type="submit">Changer le mot de passe</button>
            </form>
        </section>
    </main>
</body>

</html>
