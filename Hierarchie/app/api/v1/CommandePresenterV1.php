<?php

namespace app\api\v1;

final class CommandePresenterV1
{
    /**
     * Conserve exactement le contrat historique de l'API v1.
     */
    public static function presenter(array $commande): array
    {
        return $commande;
    }
}
