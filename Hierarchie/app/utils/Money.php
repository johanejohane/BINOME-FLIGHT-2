<?php

declare(strict_types=1);

namespace app\utils;

// Les prix sont stockés en base en centimes (entiers) pour éviter
//  les erreurs d'arrondi des nombres décimaux.
final class Money
{
    public const MAX_CENTS = 999999999;

    // Convertit "12", "12.5" ou "12,50" en centimes (1200, 1250, 1250). Retourne null si la saisie est invalide.
    public static function toCents($input): ?int
    {
        if (!is_string($input)) {
            return null;
        }
        $input = trim($input);
        if (preg_match('/\A(\d{1,7})(?:[.,](\d{1,2}))?\z/', $input, $m) !== 1) {
            return null;
        }
        $decimals = str_pad($m[2] ?? '', 2, '0');
        return ((int) $m[1]) * 100 + (int) $decimals;
    }
    //  Affiche 1250 sous la forme "12.50". 
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, '.', ' ');
    }

    //  Valeur à remettre dans un champ de formulaire : 1250 -> "12.50". 
    public static function toInput(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}