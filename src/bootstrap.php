<?php
/**
 * Musée 2046 — amorçage de l'application.
 * 100 % PHP natif : pas de framework, pas de Composer, pas de JavaScript.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('VIEWS', ROOT . '/views');
define('APP_NAME', 'Musée 2046');

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Paris');

// Autoloader maison : une classe = un fichier dans src/
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) require $file;
});

require __DIR__ . '/helpers.php';
