<?php

namespace app\api\v2;

final class CommandePresenterV2
{
    private const DEVISE = 'MGA';

    /**
     * Présente une commande selon le contrat de l'API v2.
     */
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => (string) $commande['client'],
            'montant' => [
                'valeur' => (int) $commande['montant'],
                'devise' => self::DEVISE,
            ],
            'statut' => (string) $commande['statut'],
            'date_commande' => (string) $commande['date_cmd'],
        ];
    }
}
