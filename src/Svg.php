<?php
declare(strict_types=1);

/**
 * Générateur d'« œuvres » en SVG, déterministe : même graine → même image.
 * Chaque salle a sa grammaire graphique (cyanotype, orbites, spirales…).
 */
final class Svg
{
    private const PALETTES = [
        'sante'     => ['#1E3F6E', '#EAF1F7', '#7FB3D5', '#E9A23B'],
        'climat'    => ['#1F4D3F', '#EEF4EF', '#7DB59A', '#E9A23B'],
        'espace'    => ['#17213F', '#E8ECF7', '#8B9BE0', '#E9A23B'],
        'esprit'    => ['#3D2A5C', '#F1EDF6', '#B39DDB', '#E9A23B'],
        'societe'   => ['#5C2A2A', '#F7EEEC', '#D9958A', '#E9A23B'],
        'quotidien' => ['#4A3B12', '#F6F2E6', '#CDB36A', '#1E3F6E'],
    ];

    public static function artwork(string $seed, string $room, int $w = 480, int $h = 360): string
    {
        $pal = self::PALETTES[$room] ?? self::PALETTES['sante'];
        $rng = self::rng($seed);
        [$bg, $paper, $mid, $accent] = $pal;

        $out = sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" role="img" aria-label="Évocation graphique">', $w, $h);
        $out .= sprintf('<rect width="%d" height="%d" fill="%s"/>', $w, $h, $bg);

        // Trame de papier cyanotype
        for ($y = 12; $y < $h; $y += 24) {
            $out .= sprintf('<line x1="0" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-opacity=".07"/>', $y, $w, $y, $paper);
        }

        switch ($room) {
            case 'espace':
                $cx = $w * (0.35 + $rng() * 0.3); $cy = $h * (0.4 + $rng() * 0.2);
                for ($i = 1; $i <= 5; $i++) {
                    $out .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="%.1f" ry="%.1f" fill="none" stroke="%s" stroke-opacity="%.2f" transform="rotate(%d %.1f %.1f)"/>',
                        $cx, $cy, 30 * $i + $rng() * 10, 12 * $i, $paper, 0.5 - $i * 0.07, (int) ($rng() * 40 - 20), $cx, $cy);
                }
                $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="18" fill="%s"/>', $cx, $cy, $accent);
                for ($i = 0; $i < 40; $i++) {
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" opacity="%.2f"/>', $rng() * $w, $rng() * $h, $rng() * 1.6 + .3, $paper, $rng() * .7 + .2);
                }
                break;

            case 'sante':
                // Double hélice
                $amp = 40 + $rng() * 30; $freq = 0.025 + $rng() * 0.015; $mid_y = $h / 2;
                $a = $b = '';
                for ($x = 0; $x <= $w; $x += 6) {
                    $y1 = $mid_y + sin($x * $freq) * $amp; $y2 = $mid_y - sin($x * $freq) * $amp;
                    $a .= ($x ? 'L' : 'M') . sprintf('%d %.1f', $x, $y1);
                    $b .= ($x ? 'L' : 'M') . sprintf('%d %.1f', $x, $y2);
                    if ($x % 24 === 0) $out .= sprintf('<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" stroke="%s" stroke-opacity=".45"/>', $x, $y1, $x, $y2, $mid);
                }
                $out .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-width="3"/><path d="%s" fill="none" stroke="%s" stroke-width="3"/>', $a, $paper, $b, $accent);
                break;

            case 'climat':
                // Courbes de niveau + soleil
                for ($i = 0; $i < 9; $i++) {
                    $y = $h * 0.35 + $i * 22; $d = sprintf('M0 %.1f', $y);
                    for ($x = 40; $x <= $w + 40; $x += 40) $d .= sprintf(' Q%d %.1f %d %.1f', $x - 20, $y + ($rng() * 30 - 15), $x, $y);
                    $out .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-opacity="%.2f" stroke-width="2"/>', $d, $i % 3 ? $mid : $paper, 0.9 - $i * 0.08);
                }
                $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s"/>', $w * (0.2 + $rng() * 0.6), $h * 0.22, 26 + $rng() * 14, $accent);
                break;

            case 'esprit':
                // Réseau de neurones
                $nodes = [];
                for ($i = 0; $i < 18; $i++) $nodes[] = [$rng() * ($w - 60) + 30, $rng() * ($h - 60) + 30];
                foreach ($nodes as $i => [$x1, $y1]) {
                    foreach ($nodes as $j => [$x2, $y2]) {
                        if ($j > $i && hypot($x2 - $x1, $y2 - $y1) < 130) {
                            $out .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="%s" stroke-opacity=".35"/>', $x1, $y1, $x2, $y2, $mid);
                        }
                    }
                }
                foreach ($nodes as $k => [$x, $y]) {
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%d" fill="%s"/>', $x, $y, $k % 5 ? 5 : 9, $k % 5 ? $paper : $accent);
                }
                break;

            case 'societe':
                // Mains / cercles concentriques qui se chevauchent
                for ($i = 0; $i < 7; $i++) {
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" fill-opacity=".18" stroke="%s" stroke-opacity=".6"/>',
                        $w * (0.2 + $rng() * 0.6), $h * (0.25 + $rng() * 0.5), 40 + $rng() * 60, $i === 3 ? $accent : $mid, $paper);
                }
                break;

            default:
                // Objets du quotidien : grille d'objets géométriques
                for ($gx = 0; $gx < 6; $gx++) {
                    for ($gy = 0; $gy < 4; $gy++) {
                        $x = 40 + $gx * 75; $y = 45 + $gy * 80; $r = $rng();
                        $fill = $r > 0.85 ? $accent : $paper;
                        $out .= $r < 0.33
                            ? sprintf('<circle cx="%d" cy="%d" r="18" fill="none" stroke="%s" stroke-width="2"/>', $x, $y, $fill)
                            : ($r < 0.66
                                ? sprintf('<rect x="%d" y="%d" width="34" height="34" fill="none" stroke="%s" stroke-width="2"/>', $x - 17, $y - 17, $fill)
                                : sprintf('<path d="M%d %d l17 30 h-34z" fill="%s" fill-opacity=".8"/>', $x, $y - 17, $fill));
                    }
                }
        }

        return $out . '</svg>';
    }

    /** Petit générateur pseudo-aléatoire déterministe (LCG) à partir d'une graine texte. */
    private static function rng(string $seed): Closure
    {
        $state = crc32($seed) ?: 1;
        return function () use (&$state): float {
            $state = ($state * 1103515245 + 12345) & 0x7fffffff;
            return $state / 0x7fffffff;
        };
    }
}
