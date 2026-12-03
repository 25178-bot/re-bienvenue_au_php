<?php
declare(strict_types=1);

/** La Nuit de l'Info : du 3 décembre 16 h 39 au 4 décembre 8 h 01. */
final class Night
{
    public static function start(int $t): int { return (int) strtotime(date('Y', $t) . '-12-03 16:39', $t); }
    public static function end(int $t): int   { return (int) strtotime(date('Y', $t) . '-12-04 08:01', $t); }

    public static function isOn(int $t): bool
    {
        return $t >= self::start($t) && $t < self::end($t);
    }
}
