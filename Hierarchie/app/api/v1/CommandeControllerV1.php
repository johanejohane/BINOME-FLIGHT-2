<?php

namespace app\api\v1;

use app\models\CommandeModel;
use app\api\Reponse;
use Flight;

final class CommandeControllerV1
{
    public static function lister(): void
    {
        // $liste = CommandeModel::lister();
        // Flight::json($liste);
        Reponse::ok(CommandeModel::lister());
    }

    public static function lire($id): void
    {
        $id = (int) $id;
        $commande = CommandeModel::trouver($id);
        if ($commande == null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        // Flight::json($commande);
        Reponse::ok($commande);
    }


    private static function corps(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    private static function messageErreur(array $erreurs): string
    {
        $morceaux = [];
        foreach ($erreurs as $champ => $message) {
            $morceaux[] = "$champ : $message";
        }
        return implode(' ; ', $morceaux);
    }

    public static function creer(): void
    {
        $data = self::corps();
        if ($data === null) {
            return;
        }
        $erreurs = CommandeModel::valider($data);
        if ($erreurs) {
            Reponse::erreur(self::messageErreur($erreurs), 400);
            return;
        }
        $id = CommandeModel::creer($data);
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandeModel::trouver($id), 201);
    }

    public static function modifier($id): void
    {
        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        $data = self::corps();
        if ($data === null) {
            return;
        }
        $erreurs = CommandeModel::valider($data);
        if ($erreurs) {
            Reponse::erreur(self::messageErreur($erreurs), 400);
            return;
        }
        CommandeModel::modifier($id, $data);
        Reponse::ok(CommandeModel::trouver($id));
    }
    public static function supprimer($id): void
    {
        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        CommandeModel::supprimer($id);
        Reponse::vide();
    }
}
