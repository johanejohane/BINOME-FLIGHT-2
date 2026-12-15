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

    public static function erreurV2(
        string $code,
        string $message,
        array $champs = [],
        int $statutHttp = 400
    ): void {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => $champs,
            ],
        ], $statutHttp);
    }

     public static function vide(): void
    {
        Flight::halt(204);
    }
}
