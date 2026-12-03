<?php
declare(strict_types=1);

/** Protection CSRF : un jeton aléatoire par session, comparé en temps constant. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function check(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Lève Forbidden si le POST courant n'a pas un jeton valide. */
    public static function guard(): void
    {
        $t = $_POST['_csrf'] ?? null;
        if (!self::check(is_string($t) ? $t : null)) throw new Forbidden('Jeton CSRF invalide');
    }
}
