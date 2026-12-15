<?php
namespace app\api;
use Flight;
final class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

     public static function vide(): void
    {
        Flight::halt(204);
    }
}
