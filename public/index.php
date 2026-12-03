<?php
/**
 * Musée 2046 — contrôleur frontal unique.
 * Lancement local :  php -S localhost:8000 -t public public/index.php
 */
declare(strict_types=1);

// Serveur intégré de PHP : laisser passer les fichiers statiques (CSS, favicon…)
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file)) return false;
}

require dirname(__DIR__) . '/src/bootstrap.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_name('musee2046');
session_start();

[$status, $body, $headers] = App::handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');

http_response_code($status);
// Politique de sécurité : AUCUN script n'est autorisé. Le site prouve qu'il n'en a pas besoin.
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Powered-By: PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' (and nothing else)');
foreach ($headers as $k => $v) header("$k: $v");

echo $body;
