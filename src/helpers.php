<?php
declare(strict_types=1);

/** Échappe toute sortie dynamique (anti-XSS). */
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL interne avec query-string optionnelle. */
function url(string $path, array $q = []): string
{
    $q = array_filter($q, fn($v) => $v !== null && $v !== '');
    return $path . ($q ? '?' . http_build_query($q) : '');
}

/** Rend une vue PHP et retourne le HTML produit. */
function view(string $name, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEWS . '/' . $name . '.php';
    return (string) ob_get_clean();
}

/** Rend une vue dans le gabarit général. */
function page(string $name, array $data = []): string
{
    $data['content'] = view($name, $data);
    return view('layout', $data);
}

/** Redirection HTTP (interceptée par App en test). */
function redirect(string $to): never
{
    throw new Redirect($to);
}

/** Message flash à usage unique stocké en session. */
function flash(?string $msg = null, string $type = 'info'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Champ caché CSRF pour les formulaires. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Transforme un titre en slug ASCII. */
/** Minuscules sans accents (translittération maison, sans l'extension intl). */
function fold_accents(string $s): string
{
    static $map = ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','õ'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u',
        'ÿ'=>'y','ñ'=>'n','œ'=>'oe','æ'=>'ae','₂'=>'2'];
    return strtr(mb_strtolower($s), $map);
}

function slugify(string $s): string
{
    $s = preg_replace('/[^a-z0-9]+/', '-', fold_accents($s));
    return trim((string) $s, '-') ?: 'oeuvre';
}

/** Valeur POST nettoyée. */
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_scalar($v) ? trim((string) $v) : $default;
}

/** Paramètre GET en chaîne ('' s'il est absent ou envoyé sous forme de tableau). */
function qs(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? $v : '';
}

/** Position (en %) d'une année sur la frise 2006 → 2046. */
function year_pos(int $year): float
{
    return round(max(0, min(40, $year - 2006)) / 40 * 100, 2);
}

/** Date en français. */
function date_fr(string $sqlDate): string
{
    $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $t = strtotime($sqlDate) ?: time();
    return (int) date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
