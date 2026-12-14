<?php

declare(strict_types=1);

namespace app\utils;

// Fil d'Ariane : le dernier élément est la page courante (sans lien).
final class Breadcrumb
{
    /**
     * @param array<int, array{0: string, 1?: string|null}> $items  [libellé, adresse] ; adresse absente pour la page courante
     */
    public static function render(array $items): string
    {
        $html = '<nav class="breadcrumb" aria-label="Fil d’Ariane"><ol>';
        $last = count($items) - 1;

        foreach (array_values($items) as $index => $item) {
            $label = htmlspecialchars((string) $item[0], ENT_QUOTES, 'UTF-8');
            $url = $item[1] ?? null;

            if ($index === $last || $url === null) {
                $html .= '<li aria-current="page">' . $label . '</li>';
            } else {
                $html .= '<li><a href="'
                    . htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8')
                    . '">' . $label . '</a></li>';
            }
        }

        return $html . '</ol></nav>';
    }
}