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
        $erreurs = self::validerParametres(
            $query->page,
            $query->limite,
            $query->statut
        );
        if ($erreurs !== []) {
            Reponse::erreurV2(
                'VALIDATION',
                'Un ou plusieurs paramètres sont invalides.',
                $erreurs
            );
            return;
        }

        $page = self::entierPositif($query->page, 1);
        $limite = self::entierPositif($query->limite, self::LIMITE_PAR_DEFAUT);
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

    private static function validerParametres($page, $limite, $statut): array
    {
        $erreurs = [];

        if ($page !== null && !self::estEntierPositif($page)) {
            $erreurs['page'] = 'entier positif attendu';
        }

        if ($limite !== null) {
            if (!self::estEntierPositif($limite)) {
                $erreurs['limite'] = 'entier positif attendu';
            } elseif ((int) $limite > self::LIMITE_MAXIMALE) {
                $erreurs['limite'] = 'valeur maximale : ' . self::LIMITE_MAXIMALE;
            }
        }

        if (
            $statut !== null
            && $statut !== ''
            && (!is_string($statut) || !in_array($statut, CommandeModel::STATUTS, true))
        ) {
            $erreurs['statut'] = 'valeur autorisée : ' . implode(', ', CommandeModel::STATUTS);
        }

        return $erreurs;
    }

    private static function estEntierPositif($valeur): bool
    {
        return is_scalar($valeur)
            && preg_match('/^[1-9][0-9]*$/', (string) $valeur) === 1;
    }
}
