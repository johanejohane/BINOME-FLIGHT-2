<?php

/**
 * @var int $code
 * @var string $title
 * @var string $message
 * @var string $hint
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

    <title><?= $e($title) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
</head>

<body>

    <main>

        <h1><?= $e($title) ?></h1>

        <p class="flash flash-error" role="alert">
            <span class="flash-icon" aria-hidden="true">✖</span>
            <strong>Erreur <?= (int) $code ?> :</strong>
            <?= $e($message) ?>
        </p>

        <p><?= $e($hint) ?></p>

        <p>
            <a href="/home">Retour à l’accueil</a>
        </p>

    </main>

</body>

</html>