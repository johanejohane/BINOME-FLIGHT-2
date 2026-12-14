<?php

declare(strict_types=1);

namespace app\utils;

use Flight;

// Page d'erreur lisible (accès refusé, introuvable...) à la place d'un texte brut.
// Le message vient toujours du code de l'application, jamais d'une exception :
// aucune trace technique n'est montrée à l'utilisateur.
final class ErrorPage
{
    private const TITLES = [
        400 => 'Requête incorrecte',
        403 => 'Accès refusé',
        404 => 'Page introuvable',
        405 => 'Action non autorisée',
        500 => 'Un problème est survenu',
    ];

    private const HINTS = [
        400 => 'Retournez à la page précédente et vérifiez les informations envoyées.',
        403 => 'Vous n’avez pas le droit d’effectuer cette action, ou votre session a expiré. '
            . 'Rechargez la page ou reconnectez-vous.',
        404 => 'Vérifiez l’adresse saisie ou retournez à l’accueil.',
        405 => 'Cette adresse ne peut pas être utilisée de cette façon.',
        500 => 'Réessayez dans un instant. Si le problème continue, contactez un administrateur.',
    ];

    public static function halt(int $code, string $message): void
    {
        $html = Flight::view()->fetch('error', [
            'code' => $code,
            'title' => self::TITLES[$code] ?? 'Une erreur est survenue',
            'message' => $message,
            'hint' => self::HINTS[$code] ?? 'Retournez à l’accueil et réessayez.',
        ]);

        Flight::halt($code, $html);
    }
}