<?php
declare(strict_types=1);

/**
 * Charte graphique du musée, définie UNE fois en PHP.
 * Elle alimente à la fois le CSS (variables injectées dans la page) et les SVG générés.
 */
final class Theme
{
    /** Couleur de chaque salle : [mur, papier, trait secondaire]. */
    public const ROOMS = [
        'sante'     => ['#1E3F6E', '#EAF1F7', '#7FB3D5'],
        'climat'    => ['#1F4D3F', '#EEF4EF', '#7DB59A'],
        'espace'    => ['#17213F', '#E8ECF7', '#8B9BE0'],
        'esprit'    => ['#3D2A5C', '#F1EDF6', '#B39DDB'],
        'societe'   => ['#6B2F2A', '#F7EEEC', '#D9958A'],
        'quotidien' => ['#5A4614', '#F6F2E6', '#CDB36A'],
        'nuit'      => ['#0B1626', '#E8ECF7', '#8B9BE0'],
    ];

    public const SODIUM = '#E9A23B'; // lumière d'exposition
    public const HALO   = '#FFE3B0'; // cœur du faisceau
    public const NIGHT  = '#0E1A2F'; // murs du musée la nuit

    public static function room(string $slug): array
    {
        return self::ROOMS[$slug] ?? self::ROOMS['sante'];
    }

    /** Variables CSS des salles, injectées par le gabarit. */
    public static function css(): string
    {
        $out = '';
        foreach (self::ROOMS as $slug => [$wall, , $line]) {
            $out .= ".door--$slug{--room:$wall;--room-line:$line}";
        }
        return $out;
    }
}
