<?php
declare(strict_types=1);

/**
 * Générateur d'images SVG, 100 % PHP et déterministe : même graine → même image.
 * - artwork() : l'« œuvre » de chaque fiche, avec sa grammaire graphique par salle ;
 * - hall()    : la grande galerie du musée, vue de nuit (élément signature de l'accueil).
 */
final class Svg
{
    public static function artwork(string $seed, string $room, int $year = 0, int $w = 480, int $h = 360): string
    {
        $motif = Motifs::draw($seed, Theme::room($room)[1], Theme::SODIUM, Theme::room($room)[2]);
        $futur = $year > 2026;
        [$bg, $paper, $mid] = Theme::room($room);
        $accent = $room === 'quotidien' ? '#9DC1EE' : Theme::SODIUM;
        $rng = self::rng($seed);
        $deep = self::shade($bg, -0.45);

        $out = sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" role="img" aria-label="Évocation graphique">', $w, $h);
        $out .= '<defs>'
            . sprintf('<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="%s"/><stop offset="1" stop-color="%s"/></linearGradient>', $bg, $deep)
            . sprintf('<radialGradient id="spot" cx=".5" cy="-.1" r=".9"><stop offset="0" stop-color="%s" stop-opacity=".35"/><stop offset=".55" stop-color="%s" stop-opacity=".06"/><stop offset="1" stop-color="%s" stop-opacity="0"/></radialGradient>', Theme::HALO, Theme::HALO, Theme::HALO)
            . '<radialGradient id="vig" cx=".5" cy=".5" r=".75"><stop offset=".6" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></radialGradient>'
            . '<filter id="glow" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="6" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>'
            . '</defs>';
        $out .= sprintf('<rect width="%d" height="%d" fill="url(#bg)"/>', $w, $h);

        // Trame de papier cyanotype (quadrillage de plan quand l'œuvre a son illustration)
        for ($y = 12; $y < $h; $y += 24) {
            $out .= sprintf('<line x1="0" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-opacity=".05"/>', $y, $w, $y, $paper);
        }
        if ($motif) {
            for ($x = 12; $x < $w; $x += 24) {
                $out .= sprintf('<line x1="%d" y1="0" x2="%d" y2="%d" stroke="%s" stroke-opacity=".04"/>', $x, $x, $h, $paper);
            }
        }
        $head = $out; $out = '';

        switch ($room) {
            case 'espace':
                for ($i = 0; $i < 70; $i++) {
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.2f" fill="%s" opacity="%.2f"/>', $rng() * $w, $rng() * $h, $rng() * 1.5 + .3, $paper, $rng() * .7 + .2);
                }
                $cx = $w * (0.3 + $rng() * 0.4); $cy = $h * (0.38 + $rng() * 0.24);
                $tilt = (int) ($rng() * 50 - 25);
                for ($i = 1; $i <= 6; $i++) {
                    $out .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="%.1f" ry="%.1f" fill="none" stroke="%s" stroke-opacity="%.2f" transform="rotate(%d %.1f %.1f)"/>',
                        $cx, $cy, 28 * $i + $rng() * 12, 10 * $i, $mid, 0.75 - $i * 0.1, $tilt, $cx, $cy);
                    $a = $rng() * M_PI * 2;
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" transform="rotate(%d %.1f %.1f)"/>', $cx + cos($a) * (28 * $i + 6), $cy + sin($a) * 10 * $i, 2 + $rng() * 3, $paper, $tilt, $cx, $cy);
                }
                $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="20" fill="%s" filter="url(#glow)"/>', $cx, $cy, $accent);
                break;

            case 'sante':
                $amp = 45 + $rng() * 30; $freq = 0.022 + $rng() * 0.014; $my = $h / 2; $ph = $rng() * 6;
                $a = $b = '';
                for ($x = -10; $x <= $w + 10; $x += 5) {
                    $y1 = $my + sin($x * $freq + $ph) * $amp; $y2 = $my - sin($x * $freq + $ph) * $amp;
                    $a .= ($x > -10 ? 'L' : 'M') . sprintf('%d %.1f', $x, $y1);
                    $b .= ($x > -10 ? 'L' : 'M') . sprintf('%d %.1f', $x, $y2);
                    if ($x % 20 === 0) $out .= sprintf('<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" stroke="%s" stroke-opacity=".5" stroke-width="2"/>', $x, $y1, $x, $y2, $mid);
                }
                $out .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-width="4" stroke-linecap="round"/>', $a, $paper);
                $out .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-width="4" stroke-linecap="round" filter="url(#glow)"/>', $b, $accent);
                break;

            case 'climat':
                $sx = $w * (0.2 + $rng() * 0.6);
                $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" filter="url(#glow)"/>', $sx, $h * 0.26, 28 + $rng() * 12, $accent);
                for ($i = 0; $i < 10; $i++) {
                    $y = $h * 0.42 + $i * 20; $d = sprintf('M-20 %.1f', $y);
                    for ($x = 30; $x <= $w + 60; $x += 50) $d .= sprintf(' Q%d %.1f %d %.1f', $x - 25, $y + ($rng() * 34 - 17), $x, $y);
                    $out .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-opacity="%.2f" stroke-width="%.1f"/>', $d, $i % 3 ? $mid : $paper, 0.95 - $i * 0.07, 2.6 - $i * 0.15);
                }
                break;

            case 'esprit':
                $nodes = [];
                for ($i = 0; $i < 20; $i++) $nodes[] = [$rng() * ($w - 60) + 30, $rng() * ($h - 60) + 30];
                foreach ($nodes as $i => [$x1, $y1]) {
                    foreach ($nodes as $j => [$x2, $y2]) {
                        if ($j > $i && hypot($x2 - $x1, $y2 - $y1) < 125) {
                            $out .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="%s" stroke-opacity=".4"/>', $x1, $y1, $x2, $y2, $mid);
                        }
                    }
                }
                foreach ($nodes as $k => [$x, $y]) {
                    $out .= $k % 5
                        ? sprintf('<circle cx="%.1f" cy="%.1f" r="4.5" fill="%s"/>', $x, $y, $paper)
                        : sprintf('<circle cx="%.1f" cy="%.1f" r="8" fill="%s" filter="url(#glow)"/>', $x, $y, $accent);
                }
                break;

            case 'societe':
                for ($i = 0; $i < 8; $i++) {
                    $out .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" fill-opacity="%s" stroke="%s" stroke-opacity=".55"/>',
                        $w * (0.18 + $rng() * 0.64), $h * (0.25 + $rng() * 0.5), 38 + $rng() * 58,
                        $i === 4 ? $accent : $mid, $i === 4 ? '.55' : '.16', $paper);
                }
                break;

            default: // quotidien : inventaire d'objets
                for ($gx = 0; $gx < 6; $gx++) {
                    for ($gy = 0; $gy < 4; $gy++) {
                        $x = 40 + $gx * 80; $y = 48 + $gy * 86; $r = $rng();
                        $fill = $r > 0.86 ? Theme::SODIUM : $paper;
                        $out .= $r < 0.33
                            ? sprintf('<circle cx="%d" cy="%d" r="19" fill="none" stroke="%s" stroke-width="2.5"/>', $x, $y, $fill)
                            : ($r < 0.66
                                ? sprintf('<rect x="%d" y="%d" width="36" height="36" rx="3" fill="none" stroke="%s" stroke-width="2.5"/>', $x - 18, $y - 18, $fill)
                                : sprintf('<path d="M%d %d l18 32 h-36z" fill="%s" fill-opacity=".85"/>', $x, $y - 18, $fill));
                    }
                }
        }

        // Fond de salle discret + illustration propre à l'œuvre (ou motif de salle seul pour une œuvre sans illustration)
        $out = $head . ($motif ? '<g opacity=".16">' . $out . '</g>' : $out);
        if ($motif) {
            $out .= $futur
                ? '<g class="souvenir-du-futur" stroke-dasharray="9 5" opacity=".92">' . $motif . '</g>'
                : $motif;
        }

        $out .= sprintf('<rect width="%d" height="%d" fill="url(#spot)"/><rect width="%d" height="%d" fill="url(#vig)"/>', $w, $h, $w, $h);

        // Plaque gravée avec l'année ; en pointillés pour un souvenir du futur
        if ($year > 0) {
            $out .= sprintf('<g transform="translate(%d %d)"><rect width="76" height="30" rx="2" fill="#0A1424" fill-opacity=".85" stroke="%s" stroke-opacity=".7"%s/>'
                . '<text x="38" y="21" text-anchor="middle" font-family="Palatino Linotype, Book Antiqua, Georgia, serif" font-size="18" fill="%s" letter-spacing="1">%d</text></g>',
                16, $h - 46, Theme::SODIUM, $futur ? ' stroke-dasharray="4 3"' : '', $paper, $year);
        }
        return $out . '</svg>';
    }

    /**
     * La grande galerie, de nuit : des arches qui s'enfoncent vers une porte lumineuse
     * où se lève la lune (clin d'œil à la Nuit de l'Info). Étoiles scintillantes en CSS
     * interne au SVG, désactivées si $calme (préférence « aucune animation »).
     */
    public static function hall(bool $calme = false): string
    {
        $W = 800; $H = 640; $cx = 400; $vy = 352;
        $rng = self::rng('galerie-2046');
        $rooms = array_values(array_filter(Theme::ROOMS, fn($k) => $k !== 'nuit', ARRAY_FILTER_USE_KEY));

        $o = sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" role="img" aria-label="La grande galerie du musée, la nuit">', $W, $H);
        $o .= '<defs>'
            . '<linearGradient id="ciel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#060D1A"/><stop offset=".55" stop-color="#132A4C"/><stop offset="1" stop-color="#1E3F6E"/></linearGradient>'
            . '<linearGradient id="sol" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2A4A78"/><stop offset="1" stop-color="#0B1626"/></linearGradient>'
            . sprintf('<radialGradient id="porte" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="%s"/><stop offset=".35" stop-color="%s" stop-opacity=".8"/><stop offset="1" stop-color="%s" stop-opacity="0"/></radialGradient>', Theme::HALO, Theme::SODIUM, Theme::SODIUM)
            . sprintf('<radialGradient id="flaque" cx=".5" cy="0" r=".6"><stop offset="0" stop-color="%s" stop-opacity=".45"/><stop offset="1" stop-color="%s" stop-opacity="0"/></radialGradient>', Theme::SODIUM, Theme::SODIUM)
            . '<filter id="flou" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="3"/></filter>'
            . '</defs>';
        if (!$calme) {
            $o .= '<style>.t{animation:t 4s ease-in-out infinite}@keyframes t{50%{opacity:.15}}@media (prefers-reduced-motion:reduce){.t{animation:none}}</style>';
        }

        // Ciel et étoiles
        $o .= sprintf('<rect width="%d" height="%d" fill="url(#ciel)"/>', $W, $H);
        for ($i = 0; $i < 120; $i++) {
            $o .= sprintf('<circle class="t" style="animation-delay:-%.1fs" cx="%.1f" cy="%.1f" r="%.2f" fill="#E8ECF7" opacity="%.2f"/>',
                $rng() * 4, $rng() * $W, $rng() * $vy * 0.95, $rng() * 1.3 + .3, $rng() * .6 + .3);
        }

        // Sol miroir et lignes de fuite
        $o .= sprintf('<rect y="%d" width="%d" height="%d" fill="url(#sol)"/>', $vy, $W, $H - $vy);
        for ($x = -800; $x <= 1600; $x += 110) {
            $o .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#E8ECF7" stroke-opacity=".09"/>', $cx, $vy, $x, $H);
        }
        for ($k = 1; $k <= 8; $k++) {
            $y = $vy + ($H - $vy) * (1 - 0.72 ** $k);
            $o .= sprintf('<line x1="0" y1="%.1f" x2="%d" y2="%.1f" stroke="#E8ECF7" stroke-opacity="%.2f"/>', $y, $W, $y, 0.04 + $k * 0.008);
        }

        // Porte lumineuse au point de fuite, lune qui se lève
        $o .= sprintf('<ellipse cx="%d" cy="%d" rx="160" ry="120" fill="url(#porte)" opacity=".55"/>', $cx, $vy - 30);
        // la lune se lève au bout de la galerie, encadrée par la dernière arche
        $o .= sprintf('<circle cx="%d" cy="%d" r="13" fill="%s"/><circle cx="%d" cy="%d" r="11" fill="#2A4A78"/>', $cx, $vy - 16, Theme::HALO, $cx + 6, $vy - 20);
        $o .= sprintf('<ellipse cx="%d" cy="%d" rx="220" ry="70" fill="url(#flaque)"/>', $cx, $vy + 4);

        // Arches de la plus lointaine à la plus proche, avec socles éclairés
        for ($i = 7; $i >= 0; $i--) {
            $s = 0.74 ** $i;
            $base = $vy + ($H - $vy + 20) * $s;
            $hgt = 560 * $s; $wid = 600 * $s; $sw = max(2, 34 * $s);
            $top = $base - $hgt; $r = $wid / 2;
            $d = sprintf('M%.1f %.1f V%.1f A%.1f %.1f 0 0 1 %.1f %.1f V%.1f', $cx - $r, $base, $top + $r, $r, $r, $cx + $r, $top + $r, $base);
            $o .= sprintf('<path d="%s" fill="none" stroke="#0A1424" stroke-width="%.1f"/>', $d, $sw);
            $o .= sprintf('<path d="%s" fill="none" stroke="#9DC1EE" stroke-opacity="%.2f" stroke-width="%.1f" transform="translate(%.1f 0)"/>', $d, 0.35 - $i * 0.03, max(.6, 2 * $s), -$sw * .35);

            // une œuvre exposée sur un socle, entre deux arches, alternativement à gauche et à droite
            if ($i > 0 && $i < 7) {
                $side = $i % 2 ? -1 : 1;
                $px = $cx + $side * $r * 0.62; $ph = 70 * $s; $pw = 26 * $s;
                [$col] = $rooms[$i % count($rooms)];
                $o .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="%.1f" ry="%.1f" fill="%s" opacity=".35" filter="url(#flou)"/>', $px, $base - 2, $pw * 2.2, $pw * .5, Theme::SODIUM);
                $o .= sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#0A1424" stroke="#9DC1EE" stroke-opacity=".25"/>', $px - $pw / 2, $base - $ph, $pw, $ph);
                $o .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s" stroke="%s" stroke-width="%.1f"/>', $px, $base - $ph - 12 * $s, 11 * $s, $col, Theme::SODIUM, max(.8, 2 * $s));
            }
        }

        return $o . '</svg>';
    }

    /** Éclaircit (>0) ou assombrit (<0) une couleur hexadécimale. */
    private static function shade(string $hex, float $f): string
    {
        $c = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        $c = array_map(fn($v) => (int) round($f < 0 ? $v * (1 + $f) : $v + (255 - $v) * $f), $c);
        return vsprintf('#%02X%02X%02X', $c);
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
