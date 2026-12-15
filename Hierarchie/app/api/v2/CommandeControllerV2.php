<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\CommandeModel;
use Flight;

final class CommandeControllerV2
{
    private const LIMITE_PAR_DEFAUT = 10;
    private const LIMITE_MAXIMALE = 100;

    public static function lister(): void
    {
        $query = Flight::request()->query;
        $page = self::entierPositif($query->page, 1);
        $limite = min(
            self::entierPositif($query->limite, self::LIMITE_PAR_DEFAUT),
            self::LIMITE_MAXIMALE
        );
        $statut = self::statut($query->statut);
        $decalage = ($page - 1) * $limite;

        $total = CommandeModel::compter($statut);
        $commandes = array_map(
            [CommandePresenterV2::class, 'presenter'],
            CommandeModel::lister($statut, $limite, $decalage)
        );

        Reponse::ok([
            'data' => $commandes,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
                'total_pages' => (int) ceil($total / $limite),
            ],
        ]);
    }

    private static function entierPositif($valeur, int $defaut): int
    {
        if (!is_scalar($valeur) || !preg_match('/^[1-9][0-9]*$/', (string) $valeur)) {
            return $defaut;
        }

        return (int) $valeur;
    }

    private static function statut($valeur): ?string
    {
        if (!is_string($valeur) || $valeur === '') {
            return null;
        }

        return $valeur;
    }
}
