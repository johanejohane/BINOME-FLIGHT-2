<?php

declare(strict_types=1);

namespace app\utils;

// Mémorise la dernière adresse d'une liste (avec ses filtres, son tri et sa page) pour que
// les liens « retour à la liste » ramènent exactement là où l'utilisateur était.
final class ListContext
{
    private const MAX_LENGTH = 500;

    // À appeler dans l'action d'une liste : $key = 'orders', $path = '/orders'.
    public static function remember(string $key, string $path): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        if (
            !is_string($uri)
            || strlen($uri) > self::MAX_LENGTH
            || preg_match('/[\x00-\x20\x7F]/', $uri) === 1
            || !self::belongsTo($uri, $path)
        ) {
            return;
        }

        $_SESSION['list_context'][$key] = $uri;
    }

    // Adresse mémorisée, ou $default (= $path) si rien n'est mémorisé.
    public static function url(string $key, string $default): string
    {
        $url = $_SESSION['list_context'][$key] ?? null;

        // Seule une adresse du même chemin est acceptée : jamais de redirection vers l'extérieur.
        if (!is_string($url) || !self::belongsTo($url, $default)) {
            return $default;
        }

        return $url;
    }

    private static function belongsTo(string $uri, string $path): bool
    {
        return $uri === $path || strncmp($uri, $path . '?', strlen($path) + 1) === 0;
    }
}