<?php
namespace app\utils;
use DateTimeImmutable;

// Outils pour les listes : lecture sûre des paramètres de l'adresse (?q=...&sort=...),
// construction des liens qui conservent ces paramètres, en-têtes de colonnes triables.
// Toute valeur reçue de l'adresse est contrôlée ici avant d'arriver à la base.
final class ListQuery
{
    // À ajouter après chaque « LIKE ? » pour que % _ et \ saisis par l'utilisateur
    // soient traités comme du texte normal.
    public const LIKE_ESCAPE = " ESCAPE '\\'";

    // Texte de recherche : chaîne, sans caractères de contrôle, 100 caractères maximum.
    public static function text($value, int $maxLength = 100): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value)) ?? '';

        return mb_substr($value, 0, $maxLength);
    }

    // Entier strictement positif, sinon null.
    public static function positiveInt($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);

        return (is_int($int) && $int > 0) ? $int : null;
    }

    // Date au format AAAA-MM-JJ qui existe vraiment, sinon null.
    public static function date($value): ?string
    {
        if (
            !is_string($value)
            || preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $m) !== 1
        ) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    // Lendemain d'une date AAAA-MM-JJ (pour « jusqu'à cette date incluse »).
    public static function nextDay(string $date): string
    {
        return (new DateTimeImmutable($date))
            ->modify('+1 day')
            ->format('Y-m-d');
    }

    // Valeur parmi une liste autorisée, sinon chaîne vide (= pas de filtre).
    public static function oneOf($value, array $allowed): string
    {
        return (is_string($value) && in_array($value, $allowed, true))
            ? $value
            : '';
    }

    /**
     * Colonne et sens de tri : seules les colonnes de la liste blanche sont acceptées.
     *
     * @param  array<int,string> $allowedKeys
     * @return array{0: string, 1: string}  [colonne, 'asc' ou 'desc']
     */
    public static function sort(
        $requestedSort,
        $requestedDir,
        array $allowedKeys,
        string $defaultSort,
        string $defaultDir
    ): array {
        $sort = (is_string($requestedSort) && in_array($requestedSort, $allowedKeys, true))
            ? $requestedSort
            : $defaultSort;

        $dir = ($requestedDir === 'asc' || $requestedDir === 'desc')
            ? $requestedDir
            : $defaultDir;

        return [$sort, $dir];
    }

    // Numéro de page demandé, ramené entre 1 et le nombre de pages.
    public static function page($value, int $totalPages): int
    {
        $requested = filter_var($value, FILTER_VALIDATE_INT);

        return (is_int($requested) && $requested > 0)
            ? min($requested, $totalPages)
            : 1;
    }

    // « foo » devient « %foo% » avec échappement de % _ et \ (à utiliser avec LIKE_ESCAPE).
    public static function likePattern(string $text): string
    {
        return '%' . str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $text
        ) . '%';
    }

    /**
     * Adresse de la liste avec ses paramètres. Les valeurs vides ou égales
     * à la valeur par défaut sont omises pour garder des adresses propres.
     *
     * @param array<string,mixed> $params
     * @param array<string,mixed> $defaults
     */
    public static function url(string $path, array $params, array $defaults = []): string
    {
        $clean = [];

        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (
                array_key_exists($key, $defaults)
                && (string) $defaults[$key] === (string) $value
            ) {
                continue;
            }

            $clean[$key] = $value;
        }

        if ($clean === []) {
            return $path;
        }

        return $path . '?' . http_build_query($clean, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * En-tête <th> cliquable. Un clic trie sur la colonne (croissant),
     * un second clic inverse le sens. Le filtre en cours est conservé,
     * la pagination repart à la page 1.
     *
     * @param array<string,mixed> $query
     * @param array<string,mixed> $defaults
     */
    public static function sortHeader(
        string $label,
        string $key,
        string $path,
        array $query,
        array $defaults,
        string $currentSort,
        string $currentDir
    ): string {
        $h = static function (string $value): string {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        };

        $isCurrent = $key === $currentSort;
        $nextDir = ($isCurrent && $currentDir === 'asc') ? 'desc' : 'asc';

        $url = self::url(
            $path,
            array_merge($query, ['sort' => $key, 'dir' => $nextDir, 'page' => 1]),
            $defaults
        );

        if ($isCurrent) {
            $aria = $currentDir === 'asc' ? 'ascending' : 'descending';
            $arrow = $currentDir === 'asc' ? '▲' : '▼';
        } else {
            $aria = 'none';
            $arrow = '';
        }

        $title = 'Trier par ' . $label . ($nextDir === 'asc' ? ' (croissant)' : ' (décroissant)');

        return '<th aria-sort="' . $aria . '">'
            . '<a href="' . $h($url) . '" title="' . $h($title) . '">'
            . $h($label)
            . ($arrow !== '' ? ' <span aria-hidden="true">' . $arrow . '</span>' : '')
            . '</a></th>';
    }
}