<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Créer un utilisateur</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

    <main>

        <h1>Créer un utilisateur</h1>

        <p>
            <a href="/users">
                Retour à la liste
            </a>
        </p>

        <form action="/users" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

            <input
                type="hidden"
                name="form_token"
                value="<?= htmlspecialchars(
                            $formToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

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
                    aria-invalid="<?= isset($errors['username']) ? 'true' : 'false' ?>"
                    <?= isset($errors['username']) ? 'aria-describedby="username-error"' : '' ?>
                    value="<?= htmlspecialchars(
                                $form['username'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                    required>

                <?php if (isset($errors['username'])): ?>
                    <p id="username-error" role="alert">
                        <?= htmlspecialchars($errors['username'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

            </div>

            <div>

                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                    <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>
                    value="<?= htmlspecialchars(
                                $form['email'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                    required>

                <?php if (isset($errors['email'])): ?>
                    <p id="email-error" role="alert">
                        <?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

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
                    aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>"
                    <?= isset($errors['password']) ? 'aria-describedby="password-error"' : '' ?>
                    required>

                <?php if (isset($errors['password'])): ?>
                    <p id="password-error" role="alert">
                        <?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

            </div>

            <button type="submit">
                Créer l'utilisateur
            </button>

        </form>

    </main>

</body>

</html>
