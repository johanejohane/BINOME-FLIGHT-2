<?php

declare(strict_types=1);

/**
 * Étape 9 : mesure du contraste des couleurs de la charte (formule WCAG 2.1).
 *
 * Usage (depuis la racine du projet) :
 *   php tests/contrast.php
 *
 * Seuils : 4.5:1 minimum pour un texte normal (niveau AA), 7:1 pour le niveau AAA,
 * 3:1 pour les éléments d'interface (bordures de champs, icônes).
 */

function luminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    $channels = [
        hexdec(substr($hex, 0, 2)) / 255,
        hexdec(substr($hex, 2, 2)) / 255,
        hexdec(substr($hex, 4, 2)) / 255,
    ];

    foreach ($channels as $i => $c) {
        $channels[$i] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function ratio(string $foreground, string $background): float
{
    $a = luminance($foreground);
    $b = luminance($background);

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

// [description, texte, fond, seuil]
$pairs = [
    ['Texte courant sur carte blanche',          '#172033', '#ffffff', 4.5],
    ['Texte courant sur fond de page',           '#172033', '#f1f5f9', 4.5],
    ['Texte secondaire (muted) sur blanc',       '#475569', '#ffffff', 4.5],
    ['Texte secondaire (muted) sur fond de page', '#475569', '#f1f5f9', 4.5],
    ['Lien / couleur principale sur blanc',      '#1d4ed8', '#ffffff', 4.5],
    ['Lien survolé sur blanc',                   '#1e3a8a', '#ffffff', 4.5],
    ['Bouton principal (texte blanc)',           '#ffffff', '#1d4ed8', 4.5],
    ['Bouton principal survolé',                 '#ffffff', '#1e3a8a', 4.5],
    ['Bouton secondaire (texte principal)',      '#1d4ed8', '#ffffff', 4.5],
    ['Bouton danger (texte blanc)',              '#ffffff', '#b91c1c', 4.5],
    ['Bouton danger survolé',                    '#ffffff', '#991b1b', 4.5],
    ['En-tête de tableau',                       '#334155', '#f1f5f9', 4.5],
    ['Barre du haut : nom du logo',              '#ffffff', '#0f172a', 4.5],
    ['Barre du haut : couleur d\'accent',        '#f59e0b', '#0f172a', 3.0],
    ['Message de succès',                        '#14532d', '#dcfce7', 4.5],
    ['Message d\'erreur',                        '#7f1d1d', '#fee2e2', 4.5],
    ['Bordure de champ sur blanc (interface)',   '#64748b', '#ffffff', 3.0],
    ['Texte désactivé (information facultative)', '#64748b', '#ffffff', 4.5],
];

$failures = 0;
$min = null;

printf("%-46s %-8s %-8s %8s  %s\n", 'Paire de couleurs', 'Texte', 'Fond', 'Ratio', 'Résultat');
echo str_repeat('-', 88), "\n";

foreach ($pairs as [$label, $fg, $bg, $threshold]) {
    $value = ratio($fg, $bg);
    $ok = $value >= $threshold;
    $failures += $ok ? 0 : 1;
    $min = $min === null ? $value : min($min, $value);

    printf(
        "%-46s %-8s %-8s %6.2f:1  %s (seuil %.1f)\n",
        $label,
        $fg,
        $bg,
        $value,
        $ok ? 'OK    ' : 'ÉCHEC ',
        $threshold
    );
}

echo str_repeat('-', 88), "\n";
printf("Plus faible contraste mesuré : %.2f:1\n", $min);
echo $failures === 0 ? "Toutes les paires respectent leur seuil.\n" : "$failures paire(s) à corriger.\n";

exit($failures === 0 ? 0 : 1);