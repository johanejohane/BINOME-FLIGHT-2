<?php

declare(strict_types=1);

namespace app\utils;

// Messages de retour après une action. Chaque message est accompagné d'une icône ET d'un mot
// (« Succès » / « Erreur ») : la couleur seule ne porte jamais l'information.
// Les messages sont stockés en session ($_SESSION['flash_message'] et ['flash_error'])
// puis affichés une seule fois, après la redirection.
final class Flash
{
    public static function html(?string $message, ?string $error = null): string
    {
        $html = '';

        if (is_string($message) && $message !== '') {
            $html .= '<p class="flash flash-success" role="status">'
                . '<span class="flash-icon" aria-hidden="true">✔</span>'
                . '<strong>Succès :</strong> ' . self::h($message)
                . '</p>';
        }

        if (is_string($error) && $error !== '') {
            $html .= '<p class="flash flash-error" role="alert">'
                . '<span class="flash-icon" aria-hidden="true">✖</span>'
                . '<strong>Erreur :</strong> ' . self::h($error)
                . '</p>';
        }

        return $html;
    }

    private static function h(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}