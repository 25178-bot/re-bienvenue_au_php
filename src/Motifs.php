<?php
declare(strict_types=1);

/**
 * Une illustration par œuvre, dessinée en PHP sur un canevas de 480 × 360.
 * Style commun « plan d'architecte » : traits clairs ($p), un élément clé en ambre ($a),
 * détails secondaires ($m). Les œuvres ajoutées par les conservateurs sans motif
 * gardent l'image générative de leur salle.
 */
final class Motifs
{
    private const MAP = [
        'le-microcredit-recompense'               => 'microcredit',
        'le-velo-en-libre-service'                => 'velo',
        'l-ordinateur-a-35-dollars'               => 'raspberry',
        'les-ciseaux-genetiques-crispr-cas9'      => 'crispr',
        'le-boson-de-higgs'                       => 'higgs',
        'curiosity-se-pose-sur-mars'              => 'curiosity',
        'philae-se-pose-sur-une-comete'           => 'philae',
        'les-ondes-gravitationnelles'             => 'ondes',
        'l-accord-de-paris'                       => 'paris',
        'alphago-et-le-coup-37'                   => 'go',
        'la-premiere-image-d-un-trou-noir'        => 'trouNoir',
        'les-vaccins-a-arn-messager'              => 'arn',
        'alphafold-et-le-repliement-des-proteines'=> 'proteine',
        'le-solaire-electricite-la-moins-chere'   => 'solaire',
        'ingenuity-l-helicoptere-martien'         => 'ingenuity',
        'le-telescope-james-webb'                 => 'webb',
        'l-ignition-de-la-fusion'                 => 'ignition',
        'remarcher-grace-a-un-pont-numerique'     => 'moelle',
        'le-traite-de-la-haute-mer'               => 'hauteMer',
        'le-dessalinisateur-de-poche'             => 'gourde',
        'la-chaussure-qui-recharge-le-telephone'  => 'chaussure',
        'le-vaccin-universel-contre-la-grippe'    => 'grippe',
        'le-grand-recyclage'                      => 'recyclage',
        'la-traduction-universelle-hors-ligne'    => 'traduction',
        'le-langage-des-cachalots'                => 'cachalot',
        'premier-equipage-sur-mars'               => 'mars',
        'le-droit-a-la-reparation-universel'      => 'reparation',
        'les-cites-forets'                        => 'citesForets',
        'la-fusion-compacte-sur-le-reseau'        => 'tokamak',
        'la-fin-du-paludisme'                     => 'paludisme',
        'la-bibliotheque-commune'                 => 'bibliotheque',
        'le-beton-qui-respire'                    => 'beton',
        'la-40e-nuit-de-l-info'                   => 'nuitInfo',
    ];

    private static string $p = '#fff';
    private static string $a = '#E9A23B';
    private static string $m = '#999';

    public static function has(string $slug): bool { return isset(self::MAP[$slug]); }

    public static function draw(string $slug, string $p, string $a, string $m): ?string
    {
        if (!self::has($slug)) return null;
        [self::$p, self::$a, self::$m] = [$p, $a, $m];
        $fn = self::MAP[$slug];
        return '<g fill="none" stroke="' . $p . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">' . self::$fn() . '</g>';
    }

    /* ---------- petits outils ---------- */
    private static function acc(string $inner, string $extra = ''): string
    {
        return '<g stroke="' . self::$a . '" ' . $extra . '>' . $inner . '</g>';
    }
    private static function ground(int $y = 290): string
    {
        return sprintf('<path d="M40 %d H440" stroke-opacity=".5"/>', $y);
    }
    private static function hex(float $cx, float $cy, float $s): string
    {
        $pts = [];
        for ($i = 0; $i < 6; $i++) { $t = M_PI / 180 * (60 * $i - 30); $pts[] = sprintf('%.1f,%.1f', $cx + $s * cos($t), $cy + $s * sin($t)); }
        return implode(' ', $pts);
    }

    /* ---------- 2006 → 2026 ---------- */
    private static function microcredit(): string
    {
        $o = '';
        foreach ([[190, 4], [290, 2]] as [$x, $n]) {
            for ($i = 0; $i < $n; $i++) {
                $y = 262 - $i * 18;
                $o .= sprintf('<path d="M%d %d v12 a48 13 0 0 0 96 0 v-12"/><ellipse cx="%d" cy="%d" rx="48" ry="13"/>', $x - 48, $y, $x, $y);
            }
        }
        $o .= '<path d="M190 196 C190 165 196 140 206 118"/>';
        $o .= self::acc('<path d="M200 150 C170 145 160 122 168 108 C190 112 202 128 200 150Z" fill="' . self::$a . '" fill-opacity=".85"/><path d="M204 130 C220 110 244 108 252 118 C240 136 222 140 204 130Z" fill="' . self::$a . '" fill-opacity=".85"/>');
        return $o . self::ground(282);
    }

    private static function velo(): string
    {
        $o = '<circle cx="140" cy="235" r="58"/><circle cx="340" cy="235" r="58"/>';
        $o .= '<path d="M140 235 L225 235 L200 160 Z M200 160 L310 160 L225 235 M310 160 L340 235"/>';
        $o .= '<path d="M182 150 H222 M310 160 L300 128 H332" />';
        for ($i = 0; $i < 12; $i++) { $t = $i * M_PI / 6; $o .= sprintf('<path d="M140 235 l%.1f %.1f M340 235 l%.1f %.1f" stroke-width="1" stroke-opacity=".5"/>', 58 * cos($t), 58 * sin($t), 58 * cos($t), 58 * sin($t)); }
        $o .= self::acc('<circle cx="225" cy="235" r="13" stroke-width="4"/>');
        $o .= '<path d="M410 293 V150 M396 150 H424" stroke-opacity=".6"/>'; // borne de la station
        return $o . self::ground(293);
    }

    private static function raspberry(): string
    {
        $o = '<rect x="110" y="100" width="260" height="165" rx="12"/>';
        foreach ([[128, 118], [352, 118], [128, 247], [352, 247]] as [$x, $y]) $o .= sprintf('<circle cx="%d" cy="%d" r="7"/>', $x, $y);
        for ($i = 0; $i < 20; $i++) $o .= sprintf('<circle cx="%d" cy="118" r="2.6" fill="%s" stroke="none"/><circle cx="%d" cy="128" r="2.6" fill="%s" stroke="none"/>', 150 + $i * 10, self::$p, 150 + $i * 10, self::$p);
        $o .= '<rect x="350" y="150" width="40" height="28" rx="3"/><rect x="350" y="192" width="40" height="28" rx="3"/><rect x="150" y="250" width="34" height="22" rx="3"/>';
        $o .= '<path d="M245 210 H300 M245 222 H330 M200 225 V250" stroke-width="1.5" stroke-opacity=".6"/>';
        return $o . self::acc('<rect x="180" y="150" width="62" height="62" rx="4" stroke-width="4"/><path d="M190 150 v-8 M205 150 v-8 M220 150 v-8 M232 150 v-8 M190 212 v8 M205 212 v8 M220 212 v8 M232 212 v8"/>');
    }

    private static function crispr(): string
    {
        $a = $b = '';
        for ($x = 60; $x <= 420; $x += 5) {
            if ($x > 222 && $x < 258) continue;
            $y1 = 180 + sin($x * 0.035) * 55; $y2 = 180 - sin($x * 0.035) * 55;
            $a .= (($x === 60 || $x === 260) ? 'M' : 'L') . sprintf('%d %.1f', $x, $y1);
            $b .= (($x === 60 || $x === 260) ? 'M' : 'L') . sprintf('%d %.1f', $x, $y2);
        }
        $o = "<path d=\"$a\"/><path d=\"$b\" stroke=\"" . self::$m . '"/>';
        for ($x = 70; $x <= 410; $x += 20) if ($x < 215 || $x > 265) $o .= sprintf('<path d="M%d %.1f V%.1f" stroke-width="1.5" stroke-opacity=".5"/>', $x, 180 + sin($x * 0.035) * 55, 180 - sin($x * 0.035) * 55);
        return $o . self::acc('<path d="M240 180 L330 110 M240 180 L330 250" stroke-width="5"/><circle cx="240" cy="180" r="6" fill="' . self::$a . '"/><circle cx="196" cy="156" r="18" stroke-width="4"/><circle cx="196" cy="204" r="18" stroke-width="4"/><path d="M211 166 L240 180 L211 194" stroke-width="4"/>');
    }

    private static function higgs(): string
    {
        $o = '';
        foreach ([45, 90, 135] as $r) $o .= sprintf('<circle cx="240" cy="180" r="%d" stroke-opacity="%.2f" stroke-width="2"/>', $r, 0.7 - $r / 300);
        for ($i = 0; $i < 9; $i++) {
            $t = $i * 0.7 + 0.3; $bend = ($i % 2 ? 1 : -1) * 40;
            $o .= sprintf('<path d="M240 180 Q%.1f %.1f %.1f %.1f" stroke-width="2"/>', 240 + cos($t) * 70 + $bend, 180 + sin($t) * 70, 240 + cos($t + .3) * 150, 180 + sin($t + .3) * 150);
        }
        return $o . self::acc('<path d="M240 180 L400 95 M240 180 L80 265" stroke-width="4" filter="url(#glow)"/><circle cx="240" cy="180" r="8" fill="' . self::$a . '"/>');
    }

    private static function curiosity(): string
    {
        $o = '<path d="M40 275 C120 262 170 270 230 266 S360 258 440 270" stroke-opacity=".6"/>';
        $o .= '<rect x="160" y="185" width="150" height="40" rx="4"/><path d="M150 185 H320"/>';
        foreach ([170, 235, 300] as $x) $o .= sprintf('<circle cx="%d" cy="257" r="17"/><path d="M%d 225 L%d 242"/>', $x, $x, $x);
        $o .= '<path d="M285 185 V125 M175 185 L170 160 L200 160"/>';
        $o .= '<rect x="268" y="108" width="40" height="18" rx="3"/>';
        return $o . self::acc('<circle cx="300" cy="117" r="4" fill="' . self::$a . '"/><circle cx="400" cy="80" r="16" fill="' . self::$a . '" fill-opacity=".8"/>');
    }

    private static function philae(): string
    {
        $o = '<path d="M130 215 C120 175 160 160 200 170 C215 140 260 128 290 145 C320 160 318 200 300 215 C285 250 230 262 190 252 C150 248 135 235 130 215Z"/>';
        for ($i = 0; $i < 6; $i++) $o .= sprintf('<path d="M%d %d L%d %d" stroke-width="2" stroke-opacity="%.2f"/>', 300, 160 + $i * 10, 440, 90 + $i * 18, 0.6 - $i * 0.08);
        $o .= '<path d="M90 120 Q150 60 214 132" stroke-dasharray="4 8" stroke-opacity=".6"/>';
        return $o . self::acc('<rect x="206" y="128" width="30" height="20" rx="2" fill="' . self::$a . '" fill-opacity=".3" stroke-width="3"/><path d="M210 148 L200 166 M232 148 L242 166 M221 148 V168"/><path d="M206 132 L186 120 M236 132 L256 120" stroke-width="2"/>');
    }

    private static function ondes(): string
    {
        $o = '';
        for ($r = 50; $r <= 220; $r += 34) $o .= sprintf('<ellipse cx="240" cy="160" rx="%d" ry="%d" stroke-width="2" stroke-opacity="%.2f"/>', $r, $r * 0.55, 0.85 - $r / 300);
        $d = 'M60 300';
        for ($x = 60; $x <= 420; $x += 4) $d .= sprintf(' L%d %.1f', $x, 300 + sin(($x - 60) * (0.02 + ($x - 60) * 0.0004)) * (4 + ($x - 60) * 0.06));
        $o .= '<path d="' . $d . '" stroke="' . self::$m . '" stroke-width="2"/>';
        return $o . self::acc('<circle cx="222" cy="160" r="16" fill="#050A14" stroke-width="4" filter="url(#glow)"/><circle cx="262" cy="160" r="11" fill="#050A14" stroke-width="4" filter="url(#glow)"/>');
    }

    private static function paris(): string
    {
        $o = '<circle cx="220" cy="180" r="90"/><ellipse cx="220" cy="180" rx="40" ry="90" stroke-width="2"/><ellipse cx="220" cy="180" rx="72" ry="90" stroke-width="2" stroke-opacity=".6"/>';
        $o .= '<path d="M135 150 H305 M130 180 H310 M135 210 H305" stroke-width="2" stroke-opacity=".6"/>';
        $dots = '';
        for ($i = 0; $i < 12; $i++) { $t = $i * M_PI / 6; $dots .= sprintf('<circle cx="%.1f" cy="%.1f" r="4" fill="%s" stroke="none"/>', 220 + cos($t) * 112, 180 + sin($t) * 112, self::$a); }
        return $o . $dots . self::acc('<rect x="372" y="90" width="22" height="140" rx="11"/><circle cx="383" cy="248" r="20" fill="' . self::$a . '" fill-opacity=".85"/><path d="M383 230 V170" stroke-width="7"/>');
    }

    private static function go(): string
    {
        $o = '<rect x="140" y="80" width="200" height="200" stroke-width="3"/>';
        for ($i = 1; $i < 9; $i++) $o .= sprintf('<path d="M%d 80 V280 M140 %d H340" stroke-width="1.2" stroke-opacity=".6"/>', 140 + $i * 25, 80 + $i * 25);
        $stones = [[2, 2, 1], [3, 3, 0], [5, 2, 1], [6, 3, 0], [2, 6, 0], [3, 5, 1], [6, 6, 1], [5, 6, 0], [4, 4, 1], [3, 7, 0]];
        foreach ($stones as [$c, $r, $w]) $o .= sprintf('<circle cx="%d" cy="%d" r="10" fill="%s" stroke-width="1.5"/>', 140 + $c * 25, 80 + $r * 25, $w ? self::$p : '#0A1424');
        return $o . self::acc('<circle cx="315" cy="155" r="10" fill="' . self::$p . '" stroke-width="2"/><circle cx="315" cy="155" r="20" stroke-width="3" filter="url(#glow)"/>');
    }

    private static function trouNoir(): string
    {
        return self::acc('<circle cx="240" cy="178" r="78" stroke-width="30" stroke-opacity=".55" filter="url(#glow)"/><path d="M164 196 A78 78 0 0 0 316 196" stroke-width="24" stroke="' . Theme::HALO . '" stroke-opacity=".8" filter="url(#glow)"/>')
            . '<circle cx="240" cy="178" r="56" fill="#03070F" stroke="none"/>';
    }

    private static function arn(): string
    {
        $o = '<g transform="rotate(-22 240 160)"><rect x="160" y="140" width="150" height="40" rx="6"/><path d="M120 160 H160 M120 140 V180 M310 160 H385"/>';
        for ($x = 180; $x <= 290; $x += 22) $o .= sprintf('<path d="M%d 140 v10" stroke-width="2"/>', $x);
        $o .= self::acc('<rect x="225" y="146" width="80" height="28" fill="' . self::$a . '" fill-opacity=".55" stroke="none"/>') . '</g>';
        $d = 'M70 285';
        for ($x = 70; $x <= 410; $x += 5) $d .= sprintf(' L%d %.1f', $x, 285 + sin($x * 0.06) * 10);
        $o .= self::acc('<path d="' . $d . '" stroke-width="3"/>');
        for ($x = 80; $x <= 400; $x += 16) $o .= sprintf('<path d="M%d %.1f v-16" stroke-width="2" stroke-opacity=".7"/>', $x, 285 + sin($x * 0.06) * 10);
        return $o;
    }

    private static function proteine(): string
    {
        $d = 'M70 230 C110 120 150 120 165 190 S210 290 240 200 S285 90 310 170 S370 270 410 140';
        $o = '<path d="' . $d . '" stroke="' . self::$m . '" stroke-width="16" stroke-opacity=".35"/>';
        $o .= self::acc('<path d="' . $d . '" stroke-width="6"/>');
        $coil = '';
        for ($i = 0; $i < 7; $i++) $coil .= sprintf('<ellipse cx="%d" cy="%d" rx="9" ry="20" stroke-width="2"/>', 205 + $i * 9, 255 - $i * 2);
        foreach ([[70, 230], [165, 190], [240, 200], [310, 170], [410, 140]] as [$x, $y]) $coil .= sprintf('<circle cx="%d" cy="%d" r="6" fill="%s"/>', $x, $y, self::$p);
        return $o . $coil;
    }

    private static function solaire(): string
    {
        $o = '';
        $P = fn(float $u, float $v) => [110 + 220 * $u + 40 * $v, 255 - 85 * $v]; // panneau incliné
        for ($i = 0; $i <= 5; $i++) { [$x1, $y1] = $P($i / 5, 0); [$x2, $y2] = $P($i / 5, 1); $o .= sprintf('<path d="M%.1f %.1f L%.1f %.1f" stroke-width="%s"/>', $x1, $y1, $x2, $y2, $i % 5 ? '1.5' : '3'); }
        for ($j = 0; $j <= 3; $j++) { [$x1, $y1] = $P(0, $j / 3); [$x2, $y2] = $P(1, $j / 3); $o .= sprintf('<path d="M%.1f %.1f L%.1f %.1f" stroke-width="%s"/>', $x1, $y1, $x2, $y2, $j % 3 ? '1.5' : '3'); }
        $o .= '<path d="M180 255 V292 M300 255 V292"/>' . self::ground(292);
        $rays = '';
        for ($i = 0; $i < 10; $i++) { $t = $i * M_PI / 5; $rays .= sprintf('<path d="M%.1f %.1f L%.1f %.1f"/>', 370 + cos($t) * 36, 85 + sin($t) * 36, 370 + cos($t) * 50, 85 + sin($t) * 50); }
        return $o . self::acc('<circle cx="370" cy="85" r="26" fill="' . self::$a . '" filter="url(#glow)"/>' . $rays);
    }

    private static function ingenuity(): string
    {
        $o = '<rect x="215" y="190" width="50" height="42" rx="4"/><path d="M215 228 L170 285 M265 228 L310 285 M225 232 L205 285 M255 232 L275 285"/>';
        $o .= '<path d="M240 190 V112"/><path d="M110 130 L370 118 M125 150 L355 146" stroke-width="4"/>';
        $o .= '<path d="M40 288 C150 280 300 292 440 284" stroke-opacity=".5"/>';
        return $o . self::acc('<rect x="215" y="98" width="50" height="12" rx="2" fill="' . self::$a . '" fill-opacity=".6"/><ellipse cx="240" cy="298" rx="60" ry="5" stroke-dasharray="3 6"/>');
    }

    private static function webb(): string
    {
        $o = '<path d="M110 295 L370 295 L330 265 L150 265Z M120 285 H360 M130 275 H350" stroke="' . self::$m . '" stroke-width="2"/>';
        $hexes = '';
        $s = 25;
        for ($q = -2; $q <= 2; $q++) {
            for ($r = -2; $r <= 2; $r++) {
                if (max(abs($q), abs($r), abs($q + $r)) > 2 || ($q === 0 && $r === 0)) continue;
                $hexes .= sprintf('<polygon points="%s" fill="%s" fill-opacity=".9" stroke="#3A2A08" stroke-width="2"/>', self::hex(240 + $s * sqrt(3) * ($q + $r / 2), 160 + $s * 1.5 * $r, $s - 1.5), self::$a);
            }
        }
        $o .= $hexes;
        return $o . '<path d="M240 40 L160 105 M240 40 L320 105 M240 40 V95" stroke-width="2"/><circle cx="240" cy="40" r="7"/>';
    }

    private static function ignition(): string
    {
        $o = '<rect x="196" y="140" width="88" height="76" rx="10"/>';
        for ($i = -3; $i <= 3; $i++) {
            $o .= sprintf('<path d="M40 %d L200 %d M440 %d L280 %d" stroke="%s" stroke-width="2" stroke-opacity=".7"/>', 178 + $i * 34, 178 + $i * 6, 178 + $i * 34, 178 + $i * 6, self::$m);
        }
        return $o . self::acc('<circle cx="240" cy="178" r="14" fill="' . Theme::HALO . '" stroke-width="4" filter="url(#glow)"/>');
    }

    private static function moelle(): string
    {
        $o = '<path d="M210 70 C210 40 270 40 270 70 C275 95 250 102 240 104 C228 102 205 95 210 70Z"/>';
        for ($i = 0; $i < 9; $i++) {
            $y = 116 + $i * 21;
            $o .= $i === 4
                ? sprintf('<path d="M222 %d l6 6 l6 -6 l6 6 l6 -6 l6 6 l6 -6" stroke="%s" stroke-width="2"/>', $y + 8, '#D9958A')
                : sprintf('<rect x="222" y="%d" width="36" height="15" rx="5"/>', $y);
        }
        return $o . self::acc('<path d="M268 92 C330 120 330 230 266 250" stroke-dasharray="6 6" stroke-width="3"/><rect x="266" y="240" width="22" height="16" rx="3" fill="' . self::$a . '" fill-opacity=".6"/><rect x="250" y="68" width="18" height="12" rx="3" fill="' . self::$a . '" fill-opacity=".6"/>');
    }

    private static function hauteMer(): string
    {
        $o = '';
        for ($i = 0; $i < 5; $i++) {
            $y = 220 + $i * 18; $d = "M40 $y";
            for ($x = 40; $x <= 440; $x += 40) $d .= sprintf(' q20 %d 40 0', $i % 2 ? 10 : -10);
            $o .= sprintf('<path d="%s" stroke-width="2" stroke-opacity="%.2f"/>', $d, 0.9 - $i * 0.15);
        }
        $o .= '<path d="M240 215 C232 180 226 160 196 150 C214 142 234 152 240 168 C246 152 266 142 284 150 C254 160 248 180 240 215Z" fill="' . self::$p . '" fill-opacity=".9"/>';
        return $o . self::acc('<circle cx="240" cy="190" r="130" stroke-dasharray="10 10" stroke-width="2"/>');
    }

    /* ---------- 2027 → 2046 : souvenirs du futur ---------- */
    private static function gourde(): string
    {
        $o = '<rect x="250" y="130" width="64" height="150" rx="20"/><rect x="265" y="108" width="34" height="24" rx="4"/>';
        $o .= '<path d="M40 300 q20 -10 40 0 t40 0 t40 0 t40 0 t40 0 t40 0 t40 0 t40 0 t40 0 t40 0" stroke-width="2" stroke-opacity=".6"/>';
        $o .= '<ellipse cx="190" cy="130" rx="34" ry="9" transform="rotate(20 190 130)" stroke="' . self::$m . '"/>';
        return $o . self::acc('<circle cx="110" cy="80" r="24" fill="' . self::$a . '" filter="url(#glow)"/><path d="M130 94 L180 124 M180 124 L262 170" stroke-width="2"/><path d="M282 175 C268 200 268 222 282 228 C296 222 296 200 282 175Z" fill="' . self::$a . '"/><rect x="262" y="96" width="40" height="14" rx="3"/>');
    }

    private static function chaussure(): string
    {
        $o = '<path d="M100 262 V212 C135 204 165 192 182 166 L226 172 C258 204 320 214 372 228 C392 234 392 262 372 264Z"/><path d="M98 266 H376" stroke-width="7"/>';
        $o .= '<path d="M196 184 l18 -6 M206 196 l18 -6 M218 207 l18 -6" stroke-width="2"/>';
        $o .= '<rect x="340" y="70" width="52" height="92" rx="9"/>';
        return $o . self::acc('<path d="M250 96 L228 146 H250 L236 192 L278 128 H256 L268 96Z" fill="' . self::$a . '" filter="url(#glow)"/><path d="M352 140 H380 M352 128 H380 M352 116 H380" stroke-width="5"/>');
    }

    private static function grippe(): string
    {
        $o = '<circle cx="190" cy="180" r="58"/>';
        for ($i = 0; $i < 14; $i++) { $t = $i * M_PI / 7; $o .= sprintf('<path d="M%.1f %.1f L%.1f %.1f"/><circle cx="%.1f" cy="%.1f" r="5" fill="%s"/>', 190 + cos($t) * 58, 180 + sin($t) * 58, 190 + cos($t) * 80, 180 + sin($t) * 80, 190 + cos($t) * 84, 180 + sin($t) * 84, self::$m); }
        $o .= '<circle cx="175" cy="168" r="10" stroke-width="2"/><circle cx="205" cy="195" r="7" stroke-width="2"/>';
        return $o . self::acc('<path d="M310 110 L370 132 V184 C370 228 342 254 310 268 C278 254 250 228 250 184 V132Z" fill="#0A1424" fill-opacity=".75" stroke-width="5"/><path d="M282 188 L302 208 L340 164" stroke-width="6"/>');
    }

    private static function recyclage(): string
    {
        $o = '';
        foreach ([0, 120, 240] as $deg) {
            $o .= sprintf('<g transform="rotate(%d 240 180)"><path d="M240 70 A110 110 0 0 1 335 125" stroke-width="6"/><path d="M335 125 l-4 -22 M335 125 l-22 2" stroke-width="6"/></g>', $deg);
        }
        $o .= '<path d="M228 140 h24 v12 c12 6 14 14 14 24 v54 c0 6 -4 10 -10 10 h-32 c-6 0 -10 -4 -10 -10 v-54 c0 -10 2 -18 14 -24z"/>';
        $dots = '';
        foreach ([[205, 205], [275, 160], [270, 230], [200, 150]] as [$x, $y]) $dots .= sprintf('<circle cx="%d" cy="%d" r="5" fill="%s" stroke="none"/>', $x, $y, self::$a);
        return self::acc($o) . $dots;
    }

    private static function traduction(): string
    {
        $o = '<path d="M90 90 H250 a14 14 0 0 1 14 14 V176 a14 14 0 0 1 -14 14 H140 L110 216 V190 H90 a14 14 0 0 1 -14 -14 V104 a14 14 0 0 1 14 -14Z"/>';
        $o .= '<path d="M100 120 H230 M100 142 H200 M100 164 H240" stroke-width="2"/>';
        $o .= self::acc('<path d="M230 170 H390 a14 14 0 0 1 14 14 V256 a14 14 0 0 1 -14 14 H370 V296 L340 270 H230 a14 14 0 0 1 -14 -14 V184 a14 14 0 0 1 14 -14Z" stroke-width="3"/><path d="M244 205 q10 -14 20 0 t20 0 M300 205 h50 M244 236 h30 M290 236 q12 -12 24 0 t24 0" stroke-width="2.5"/>');
        return $o . '<path d="M300 110 C330 110 350 130 352 150 M340 142 l12 10 l10 -12" stroke-width="2" stroke-opacity=".6"/>';
    }

    private static function cachalot(): string
    {
        $o = '<path d="M120 196 C120 160 160 146 230 148 L320 156 C350 160 365 175 385 172 L414 146 L404 182 L426 208 L390 194 C364 206 336 216 296 218 L170 224 C134 226 120 216 120 196Z" fill="' . self::$m . '" fill-opacity=".25"/>';
        $o .= '<circle cx="168" cy="184" r="3.5" fill="' . self::$p . '"/><path d="M200 214 C210 232 230 236 244 228" stroke-width="2"/>';
        $arcs = '';
        foreach ([24, 42, 60] as $r) $arcs .= sprintf('<path d="M%.1f %.1f A%d %d 0 0 0 %.1f %.1f"/>', 112 - $r * 0.55, 190 - $r * 0.83, $r, $r, 112 - $r * 0.55, 190 + $r * 0.83);
        $dots = '';
        foreach ([300, 314, 328, 350, 364, 392] as $x) $dots .= sprintf('<circle cx="%d" cy="290" r="4" fill="%s" stroke="none"/>', $x - 200, self::$a);
        return $o . self::acc($arcs, 'stroke-width="3"') . $dots;
    }

    private static function mars(): string
    {
        $o = '<circle cx="240" cy="470" r="280" fill="#8A3B2A" fill-opacity=".55"/>';
        $o .= '<circle cx="90" cy="80" r="11" fill="#7FB3D5" stroke="none"/>';
        $steps = '';
        for ($i = 0; $i < 6; $i++) $steps .= sprintf('<ellipse cx="%d" cy="%d" rx="6" ry="3" fill="%s" stroke="none" opacity=".7"/>', 110 + $i * 22, 250 - $i * 8 + ($i % 2) * 6, self::$p);
        return $o . $steps . '<path d="M260 196 V100"/>' . self::acc('<path d="M260 100 h56 v34 h-56Z" fill="' . self::$a . '" fill-opacity=".85"/>');
    }

    private static function reparation(): string
    {
        $teeth = '';
        for ($i = 0; $i < 8; $i++) $teeth .= sprintf('<rect x="292" y="122" width="16" height="22" rx="2" transform="rotate(%d 300 190)"/>', $i * 45);
        $o = '<g stroke="' . self::$m . '">' . $teeth . '<circle cx="300" cy="190" r="48"/><circle cx="300" cy="190" r="16"/></g>';
        return $o . self::acc('<g transform="rotate(-40 220 190)"><path d="M120 178 H300 a12 12 0 0 1 0 24 H120Z" stroke-width="4"/><path d="M120 166 A28 28 0 1 0 120 214 L108 202 V178Z" stroke-width="4"/></g>');
    }

    private static function citesForets(): string
    {
        $o = '';
        $b = [[60, 200, 50], [118, 150, 46], [172, 230, 40], [220, 120, 52], [280, 180, 44], [332, 140, 50], [390, 210, 40]];
        foreach ($b as [$x, $top, $w]) {
            $o .= sprintf('<rect x="%d" y="%d" width="%d" height="%d"/>', $x, $top, $w, 292 - $top);
            for ($y = $top + 16; $y < 280; $y += 22) $o .= sprintf('<path d="M%d %d h10 M%d %d h10" stroke-width="2" stroke-opacity=".5"/>', $x + 8, $y, $x + $w - 18, $y);
            $o .= sprintf('<path d="M%d %d v-14"/><circle cx="%d" cy="%d" r="13" fill="%s" fill-opacity=".7"/>', $x + $w / 2, $top, $x + $w / 2, $top - 22, self::$m);
        }
        return $o . self::ground(292) . self::acc('<circle cx="410" cy="70" r="18" fill="' . self::$a . '" fill-opacity=".8"/>');
    }

    private static function tokamak(): string
    {
        $o = '<ellipse cx="200" cy="180" rx="130" ry="58"/><ellipse cx="200" cy="180" rx="54" ry="20"/>';
        for ($i = 0; $i < 10; $i++) { $t = $i * M_PI / 5; $o .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="12" ry="40" stroke-width="2" stroke="%s"/>', 200 + cos($t) * 92, 180 + sin($t) * 40, self::$m); }
        $o .= '<path d="M380 290 L400 120 L420 290 M388 200 H412 M376 150 H424" stroke-width="2"/><path d="M330 180 C350 150 370 140 400 140" stroke-width="2" stroke-dasharray="4 5"/>';
        return $o . self::acc('<ellipse cx="200" cy="180" rx="92" ry="38" stroke-width="7" filter="url(#glow)"/>');
    }

    private static function paludisme(): string
    {
        $o = '<ellipse cx="240" cy="190" rx="44" ry="11" transform="rotate(-10 240 190)"/><circle cx="190" cy="196" r="9"/><path d="M182 200 L140 214"/>';
        $o .= '<ellipse cx="250" cy="160" rx="38" ry="14" transform="rotate(-35 250 160)" stroke-opacity=".7"/><ellipse cx="270" cy="166" rx="34" ry="12" transform="rotate(-20 270 166)" stroke-opacity=".7"/>';
        foreach ([[215, 240, 195, 250], [240, 198, 232, 252], [262, 194, 284, 248]] as [$x1, $y1, $x2, $y2]) $o .= sprintf('<path d="M%d 196 L%d %d L%d %d" stroke-width="2"/>', $x1, $y1 > 220 ? $x1 - 10 : $x1, 228, $x2, $y2);
        return $o . self::acc('<circle cx="240" cy="190" r="110" stroke-width="10"/><path d="M162 112 L318 268" stroke-width="10"/>');
    }

    private static function bibliotheque(): string
    {
        $o = '<path d="M240 140 C200 120 140 118 90 128 V280 C140 270 200 272 240 292Z"/><path d="M240 140 C280 120 340 118 390 128 V280 C340 270 280 272 240 292Z"/><path d="M240 140 V292"/>';
        for ($i = 0; $i < 6; $i++) $o .= sprintf('<path d="M110 %d C150 %d 200 %d 222 %d M258 %d C280 %d 330 %d 370 %d" stroke-width="1.5" stroke-opacity=".6"/>', 158 + $i * 20, 152 + $i * 20, 154 + $i * 20, 164 + $i * 20, 164 + $i * 20, 154 + $i * 20, 152 + $i * 20, 158 + $i * 20);
        $rays = '';
        for ($i = 0; $i < 7; $i++) { $t = M_PI + $i * M_PI / 6; $rays .= sprintf('<path d="M%.1f %.1f L%.1f %.1f"/>', 240 + cos($t) * 40, 120 + sin($t) * 40, 240 + cos($t) * 80, 120 + sin($t) * 80); }
        return $o . self::acc($rays, 'stroke-width="3"') . self::acc('<circle cx="240" cy="120" r="10" fill="' . self::$a . '" filter="url(#glow)"/>');
    }

    private static function beton(): string
    {
        $o = '';
        for ($r = 0; $r < 5; $r++) {
            $off = $r % 2 ? 30 : 0;
            for ($c = -1; $c < 6; $c++) {
                $x = 100 + $c * 60 + $off;
                if ($x < 100 || $x + 56 > 400) continue;
                $o .= sprintf('<rect x="%d" y="%d" width="56" height="26" rx="2"/>', $x, 160 + $r * 30);
            }
        }
        $bubbles = '';
        foreach ([[140, 80, 10], [200, 110, 7], [260, 70, 12], [320, 120, 8], [360, 85, 6], [230, 135, 5]] as [$x, $y, $r]) $bubbles .= sprintf('<circle cx="%d" cy="%d" r="%d"/>', $x, $y, $r);
        return $o . self::acc($bubbles . '<path d="M140 92 V150 M260 84 V150 M320 130 V150" stroke-dasharray="3 6" stroke-width="2"/>');
    }

    private static function nuitInfo(): string
    {
        $o = '<path d="M150 260 L170 140 H310 L330 260Z"/><path d="M120 262 H360 L350 280 H130Z"/>';
        $o .= '<path d="M190 170 H240 M200 190 H280 M200 210 H260 M190 230 H230" stroke-width="2" stroke-opacity=".7"/>';
        $stars = '';
        foreach ([[80, 70], [120, 120], [420, 200], [60, 180], [400, 260]] as [$x, $y]) $stars .= sprintf('<circle cx="%d" cy="%d" r="2.5" fill="%s" stroke="none"/>', $x, $y, self::$p);
        return $o . $stars . self::acc('<path d="M400 60 A44 44 0 1 0 430 132 A36 36 0 1 1 400 60Z" fill="' . self::$a . '" filter="url(#glow)"/>')
            . sprintf('<text x="292" y="238" text-anchor="end" font-family="Palatino Linotype, Georgia, serif" font-size="34" fill="%s" stroke="none">40</text>', self::$a);
    }
}
