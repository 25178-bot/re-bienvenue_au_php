<?php
declare(strict_types=1);

/** Préférences d'accessibilité, mémorisées dans un cookie — sans JavaScript. */
final class Prefs
{
    public const OPTIONS = [
        'theme'  => ['clair' => 'Clair', 'sombre' => 'Sombre', 'contraste' => 'Contraste élevé'],
        'taille' => ['normale' => 'Normale', 'grande' => 'Grande', 'tres-grande' => 'Très grande'],
        'police' => ['standard' => 'Standard', 'lisible' => 'Très lisible (espacée)'],
        'motion' => ['normal' => 'Animations', 'reduit' => 'Aucune animation'],
    ];

    public static function defaults(): array
    {
        return array_map(fn($opts) => array_key_first($opts), self::OPTIONS);
    }

    public static function current(): array
    {
        $c = $_COOKIE['musee_prefs'] ?? '';
        $raw = is_string($c) ? json_decode($c, true) : null;
        return self::sanitize(is_array($raw) ? $raw : []);
    }

    /** Ne garde que les valeurs connues ; sinon la valeur par défaut. */
    public static function sanitize(array $in): array
    {
        $out = [];
        foreach (self::OPTIONS as $key => $opts) {
            $v = $in[$key] ?? null;
            $out[$key] = is_string($v) && isset($opts[$v]) ? $v : array_key_first($opts);
        }
        return $out;
    }

    public static function save(array $in): array
    {
        $p = self::sanitize($in);
        $json = json_encode($p);
        $_COOKIE['musee_prefs'] = $json;
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie('musee_prefs', $json, [
                'expires' => time() + 60 * 60 * 24 * 365, 'path' => '/',
                'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        return $p;
    }
}
