<?php
declare(strict_types=1);

/** Accès PDO/SQLite. La base est créée et remplie au premier appel. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function path(): string
    {
        return getenv('MUSEE_DB') ?: ROOT . '/data/musee.sqlite';
    }

    public static function pdo(): PDO
    {
        if (self::$pdo) return self::$pdo;

        $path = self::path();
        $fresh = !is_file($path) || filesize($path) === 0;
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');

        if ($fresh) {
            $pdo->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
            (require __DIR__ . '/seed.php')($pdo);
        }
        return self::$pdo = $pdo;
    }

    /** Ferme la connexion (utile aux tests pour supprimer le fichier). */
    public static function close(): void { self::$pdo = null; }

    /** Requête préparée → toutes les lignes. */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Requête préparée → première ligne ou null. */
    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    public static function run(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }
}
