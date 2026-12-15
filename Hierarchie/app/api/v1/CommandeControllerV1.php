<?php
namespace app\api\v1;
use app\models\CommandeModel;
use Flight;

final class CommandeControllerV1
{
   public static function lister() :void
   {
        $liste = CommandeModel::lister();
        Flight::json($liste);
   }

   public static function lire(int $id) :void
   {
        $commande = CommandeModel::trouver($id);
        if ($commande == null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }
    Flight::json($commande);
   }
}