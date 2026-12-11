<?php
namespace app\utils;
// Courbe d'évolution dessinée côté serveur en SVG : aucune bibliothèque JavaScript,
// compatible avec la politique de sécurité du site (CSP), lisible par un lecteur d'écran
// (titre et description) et imprimable.
final class LineChart
{
    private const WIDTH = 720;
    private const HEIGHT = 320;
    private const LEFT = 84;
    private const RIGHT = 16;
    private const TOP = 16;
    private const BOTTOM = 44;

    /**
     * @param array<int,string> $labels  une étiquette courte par point (axe horizontal)
     * @param array<int,int>    $values  montants en centimes (un par point)
     */
    public static function render(
        array $labels,
        array $values,
        string $title,
        string $description
    ): string {
        $labels = array_values($labels);
        $values = array_values($values);
        $count = count($values);

        if ($count === 0 || count($labels) !== $count) {
            return '';
        }

        $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
        $plotHeight = self::HEIGHT - self::TOP - self::BOTTOM;

        $max = max(1, max($values));
        $step = self::niceStep($max);
        $yMax = $step * (int) ceil($max / $step);

        $x = static function (int $i) use ($count, $plotWidth): float {
            if ($count === 1) {
                return self::LEFT + $plotWidth / 2;
            }

            return self::LEFT + $i * $plotWidth / ($count - 1);
        };

        $y = static function (int $value) use ($yMax, $plotHeight): float {
            return self::TOP + $plotHeight - ($value / $yMax) * $plotHeight;
        };

        $n = static function (float $number): string {
            return number_format($number, 1, '.', '');
        };

        $h = static function (string $text): string {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        };

        $svg = '<svg viewBox="0 0 ' . self::WIDTH . ' ' . self::HEIGHT . '" width="100%"'
            . ' role="img" aria-labelledby="chart-title chart-desc"'
            . ' xmlns="http://www.w3.org/2000/svg" font-family="sans-serif" font-size="12">'
            . '<title id="chart-title">' . $h($title) . '</title>'
            . '<desc id="chart-desc">' . $h($description) . '</desc>';

        // Lignes horizontales et montants de l'axe vertical
        for ($tick = 0; $tick <= $yMax; $tick += $step) {
            $ty = $n($y($tick));

            $svg .= '<line x1="' . self::LEFT . '" y1="' . $ty
                . '" x2="' . (self::WIDTH - self::RIGHT) . '" y2="' . $ty
                . '" stroke="#d1d5db" stroke-width="1"/>'
                . '<text x="' . (self::LEFT - 8) . '" y="' . $n($y($tick) + 4)
                . '" text-anchor="end" fill="#374151">' . $h(Money::format($tick)) . '</text>';
        }

        // Étiquettes de l'axe horizontal (une sur N pour ne pas se chevaucher)
        $every = max(1, (int) ceil($count / 10));

        for ($i = 0; $i < $count; $i += $every) {
            $svg .= '<text x="' . $n($x($i)) . '" y="' . (self::HEIGHT - self::BOTTOM + 20)
                . '" text-anchor="middle" fill="#374151">' . $h($labels[$i]) . '</text>';
        }

        // Courbe
        if ($count > 1) {
            $points = [];

            for ($i = 0; $i < $count; $i++) {
                $points[] = $n($x($i)) . ',' . $n($y($values[$i]));
            }

            $svg .= '<polyline fill="none" stroke="#1d4ed8" stroke-width="2"'
                . ' stroke-linejoin="round" points="' . implode(' ', $points) . '"/>';
        }

        // Points (survol = valeur exacte)
        for ($i = 0; $i < $count; $i++) {
            $svg .= '<circle cx="' . $n($x($i)) . '" cy="' . $n($y($values[$i]))
                . '" r="3.5" fill="#1d4ed8"><title>'
                . $h($labels[$i] . ' : ' . Money::format($values[$i]))
                . '</title></circle>';
        }

        return $svg . '</svg>';
    }

    // Pas « rond » (1, 2, 5 × puissance de 10) pour environ 4 graduations.
    private static function niceStep(int $max): int
    {
        $raw = $max / 4;
        $magnitude = 10 ** ((int) floor(log10($raw)));
        $normalized = $raw / $magnitude;

        if ($normalized <= 1) {
            $factor = 1;
        } elseif ($normalized <= 2) {
            $factor = 2;
        } elseif ($normalized <= 5) {
            $factor = 5;
        } else {
            $factor = 10;
        }

        return max(1, (int) ceil($factor * $magnitude));
    }
}