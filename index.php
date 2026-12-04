<?php
/**
 * Point d'entrée racine pour le mode PHP simple.
 *
 * Exemple :
 *   php -S localhost:8046 index.php
 *
 * Ce fichier permet aussi d'utiliser le projet sans configuration Apache,
 * tout en conservant public/index.php comme contrôleur frontal canonique.
 */
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    if ($path === '/' || str_contains($path, '/.') || str_ends_with(strtolower($path), '.php')) {
        // Les routes de l'application passent par public/index.php.
    } else {
        $public = realpath(__DIR__ . '/public');
        $requested = realpath(__DIR__ . '/public' . '/' . ltrim($path, '/'));

        if ($public !== false && $requested !== false
            && str_starts_with($requested, rtrim($public, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
            && is_file($requested)) {
            $types = [
                'css' => 'text/css; charset=UTF-8',
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
            ];
            $extension = strtolower(pathinfo($requested, PATHINFO_EXTENSION));
            header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
            header('Cache-Control: public, max-age=86400');
            readfile($requested);
            exit;
        }
    }
}

require __DIR__ . '/public/index.php';
