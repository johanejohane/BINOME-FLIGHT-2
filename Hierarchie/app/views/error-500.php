<?php
// Page affichée par Tracy en mode production quand une erreur inattendue se produit.
// Elle ne dépend ni de Flight ni de la session, et n'affiche aucun détail technique :
// le détail de l'erreur est enregistré dans app/log/.
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Un problème est survenu</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
</head>

<body>

    <main>

        <h1>Un problème est survenu</h1>

        <p class="flash flash-error" role="alert">
            <span class="flash-icon" aria-hidden="true">✖</span>
            <strong>Erreur 500 :</strong>
            le serveur a rencontré une erreur. L’incident a été enregistré.
        </p>

        <p>Réessayez dans un instant ou <a href="/home">retournez à l’accueil</a>.</p>

    </main>

</body>

</html>