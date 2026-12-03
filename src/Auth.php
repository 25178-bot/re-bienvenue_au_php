<?php
declare(strict_types=1);

/** Authentification des conservateurs (password_hash / password_verify). */
final class Auth
{
    /** Vrai hash bcrypt d'un mot de passe jetable : même coût de calcul pour un login inconnu. */
    public const DUMMY_HASH = '$2y$12$heckcpu4dDWMs02VECVhr.olxn1NcgHBt2BVnDjF3bkRKpu96KfCS';

    public static function attempt(string $login, string $password): bool
    {
        $row = Database::one('SELECT id, login, hash FROM curators WHERE login = ?', [$login]);
        // Vérification même si l'utilisateur n'existe pas : temps de réponse constant.
        $ok = password_verify($password, $row['hash'] ?? self::DUMMY_HASH);
        if ($ok && $row) {
            if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
            $_SESSION['curator'] = $row['login'];
            return true;
        }
        return false;
    }

    public static function check(): bool { return !empty($_SESSION['curator']); }
    public static function user(): ?string { return $_SESSION['curator'] ?? null; }
    public static function logout(): void
    {
        unset($_SESSION['curator']);
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    }

    public static function require(): void
    {
        if (!self::check()) {
            flash('Connectez-vous pour accéder aux réserves du musée.', 'erreur');
            redirect('/conservateur');
        }
    }
}
