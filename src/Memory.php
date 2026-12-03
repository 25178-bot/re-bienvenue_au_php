<?php
declare(strict_types=1);

/**
 * « Vos souvenirs du futur commencent déjà à s'effacer. »
 * L'oubli est calculé côté serveur à partir du début de la visite (session) :
 * fade(t) = 0.85 × (1 − e^(−t / 900)). Un quiz réussi restaure la mémoire.
 */
final class Memory
{
    public const MAX = 0.85;
    public const TAU = 900; // secondes

    public static function fade(int $seconds): float
    {
        if ($seconds <= 0) return 0.0;
        return round(self::MAX * (1 - exp(-$seconds / self::TAU)), 3);
    }

    public static function start(): int
    {
        if (empty($_SESSION['memory_start'])) $_SESSION['memory_start'] = time();
        return (int) $_SESSION['memory_start'];
    }

    public static function level(): float
    {
        return self::fade(time() - self::start());
    }

    public static function restore(): void
    {
        $_SESSION['memory_start'] = time();
        $_SESSION['restored'] = ($_SESSION['restored'] ?? 0) + 1;
    }

    /** Secondes écoulées depuis l'arrivée ou la dernière restauration. */
    public static function elapsed(): int
    {
        return max(0, time() - self::start());
    }

    /** Netteté prévue (en %) dans $inSeconds secondes. */
    public static function clarityIn(int $inSeconds): int
    {
        return (int) round((1 - self::fade(self::elapsed() + $inSeconds)) * 100);
    }

    /** Pourcentage de souvenirs encore nets (pour l'affichage). */
    public static function clarity(): int
    {
        return (int) round((1 - self::level()) * 100);
    }
}
