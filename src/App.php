<?php
declare(strict_types=1);

/** Noyau HTTP : route la requête et transforme les exceptions en réponses. */
final class App
{
    private static ?Router $router = null;
    /** En-têtes additionnels fixés par un contrôleur (ex. Content-Type du SVG). */
    public static array $headers = [];

    public static function router(): Router
    {
        if (!self::$router) {
            self::$router = new Router();
            (require __DIR__ . '/routes.php')(self::$router);
        }
        return self::$router;
    }

    /** @return array{0:int,1:string,2:array<string,string>} [statut, corps, en-têtes] */
    public static function handle(string $method, string $uri): array
    {
        self::$headers = ['Content-Type' => 'text/html; charset=UTF-8'];
        Memory::start();
        try {
            $body = self::router()->dispatch($method, $uri);
            return [200, $body, self::$headers];
        } catch (Redirect $r) {
            return [302, '', ['Location' => $r->to]];
        } catch (NotFound) {
            return [404, page('erreur', ['title' => 'Salle introuvable', 'code' => 404,
                'message' => 'Cette salle n\'existe pas — ou elle s\'est déjà effacée de nos souvenirs.']), self::$headers];
        } catch (Forbidden) {
            return [403, page('erreur', ['title' => 'Action refusée', 'code' => 403,
                'message' => 'Le formulaire a expiré ou ne vient pas du musée. Rechargez la page puis réessayez.']), self::$headers];
        }
    }
}
