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

    /** Ciel nocturne animé du musée. */
    public static function hall(bool $calme = false): string
    {
        $rng = self::rng('aurore-2046');
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 720" role="img" aria-label="Aurore boréale sous un ciel étoilé">
<defs>
  <radialGradient id="sky" cx=".72" cy=".64" r=".72">
    <stop stop-color="#102D47"/><stop offset="1" stop-color="#050916"/>
  </radialGradient>
  <linearGradient id="ribbon" x2="1" y2=".25">
    <stop stop-color="#7662F4" stop-opacity="0"/>
    <stop offset=".36" stop-color="#7662F4" stop-opacity=".45"/>
    <stop offset=".68" stop-color="#49F1CD"/>
    <stop offset=".86" stop-color="#AAF5F1" stop-opacity=".65"/>
    <stop offset="1" stop-color="#49F1CD" stop-opacity="0"/>
  </linearGradient>
  <linearGradient id="trail" x1="1" x2="0">
    <stop stop-color="#A3D5FF" stop-opacity="0"/>
    <stop offset="1" stop-color="#F6FCFF"/>
  </linearGradient>
  <filter id="glow" x="-20%" y="-50%" width="140%" height="200%">
    <feGaussianBlur stdDeviation="20"/>
  </filter>
</defs>
<rect width="1200" height="720" fill="url(#sky)"/>
SVG;
        if (!$calme) {
            $svg .= <<<'SVG'
<style>
  @media (prefers-reduced-motion: no-preference) {
    .star { animation: shimmer 7s ease-in-out infinite; }
    .aurora { animation: drift 18s ease-in-out infinite; }
    .aurora--back { animation: drift-back 25s ease-in-out infinite; }
    .curtain { animation: glow 9s ease-in-out infinite alternate; }
    .aurora-sweep { animation: sweep 7s linear infinite; }
    .meteor { animation: cross-sky 9s infinite; }
    .meteor--late { animation-delay: -4.5s; }
  }
  @keyframes shimmer {
    35% { opacity: .18; }
    65% { opacity: .9; }
  }
  @keyframes drift {
    33% { transform: translate(-22px, -30px) skewY(3deg); }
    67% { transform: translate(16px, 14px) skewY(-2deg); }
  }
  @keyframes drift-back {
    33% { transform: translate(42px, 16px) skewY(-4deg); }
    67% { transform: translate(-25px, -19px) skewY(2deg); }
  }
  @keyframes glow {
    from { opacity: .56; }
    to { opacity: .95; }
  }
  @keyframes sweep {
    0% { stroke-dashoffset: 18; opacity: 0; }
    18% { opacity: .8; }
    72%, 100% { stroke-dashoffset: -105; opacity: 0; }
  }
  @keyframes cross-sky {
    0% { transform: translate(85px, -50px); opacity: 0; animation-timing-function: cubic-bezier(.18, .52, .4, 1); }
    2% { opacity: .95; }
    8%, 100% { transform: translate(-250px, 147px); opacity: 0; }
  }
</style>
SVG;
        }

        for ($i = 0; $i < 150; $i++) {
            $svg .= sprintf('<circle class="star" style="animation-delay:-%.2fs" cx="%.1f" cy="%.1f" r="%.2f" fill="#E2F2FF" opacity="%.2f"/>',
                $rng() * 7, $rng() * 1200, $rng() * 720, .45 + $rng() * 1.2, .25 + $rng() * .65);
        }

        $svg .= <<<'SVG'
<g transform="translate(20 150) scale(1 .77)" opacity=".6">
  <g class="aurora aurora--back" fill="none" stroke="url(#ribbon)">
    <path d="M-140 390 C130 110 360 600 660 388 S1000 118 1320 197" stroke-width="85" filter="url(#glow)"/>
    <path d="M-140 390 C130 110 360 600 660 388 S1000 118 1320 197" stroke-width="2"/>
  </g>
</g>
<g class="aurora" fill="none" stroke="url(#ribbon)">
  <path d="M-120 490 C180 150 360 600 700 350 S980 180 1320 75" stroke-width="94" class="curtain" opacity=".65" filter="url(#glow)"/>
SVG;
        for ($i = 0; $i < 22; $i++) {
            $offset = $i * 5;
            $svg .= sprintf('<path d="M-120 %d C180 %d 360 %d 700 %d S980 %d 1320 %d" stroke-width="1.3" opacity="%.2f"/>',
                490 + $offset, 150 + $offset, 600 - $offset, 350 + $offset, 180 + $offset, 75 + $offset,
                .64 - $i * .024);
        }

        return $svg . <<<'SVG'
  <path class="aurora-sweep" d="M-120 518 C180 178 360 572 700 378 S980 208 1320 103" pathLength="100" stroke="#B9FFF2" stroke-width="3" stroke-dasharray="18 100" stroke-linecap="round" opacity="0"/>
</g>
<g opacity="0" class="meteor">
  <path d="M1040 90 L960 137" stroke="url(#trail)" stroke-width="2" stroke-linecap="round"/>
  <circle cx="960" cy="137" r="1.8" fill="#F6FCFF"/>
</g>
<g opacity="0" class="meteor meteor--late">
  <path d="M800 205 L733 244" stroke="url(#trail)" stroke-width="1.5" stroke-linecap="round"/>
  <circle cx="733" cy="244" r="1.4" fill="#F6FCFF"/>
</g>
</svg>
SVG;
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
