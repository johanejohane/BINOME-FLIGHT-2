<?php
namespace app\api\v1;
use app\models\CommandeModel;
use app\api\Reponse;
final class CommandeControllerV1
{
   public static function lister() :void
   {
        // $liste = CommandeModel::lister();
        // Flight::json($liste);
        Reponse::ok(CommandeModel::lister());
   }

   public static function lire(int $id) :void
   {
        $commande = CommandeModel::trouver($id);
        if ($commande == null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
    // Flight::json($commande);
    Reponse::ok($commande);
   }
}