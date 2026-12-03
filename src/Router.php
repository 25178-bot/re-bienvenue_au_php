<?php
declare(strict_types=1);

/** Routeur maison : motifs du type /oeuvre/{slug}, méthode GET ou POST. */
final class Router
{
    /** @var array<string, array<int, array{0:string,1:callable}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $pattern, callable $handler): void  { $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, callable $handler): void { $this->add('POST', $pattern, $handler); }

    private function add(string $method, string $pattern, callable $handler): void
    {
        // {param} → groupe nommé limité aux caractères sûrs d'un slug
        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[a-z0-9-]+)', $pattern);
        $this->routes[$method][] = ['#^' . $regex . '$#', $handler];
    }

    public function dispatch(string $method, string $uri): string
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        if ($path !== '/') $path = rtrim($path, '/');
        $method = strtoupper($method);
        if ($method === 'HEAD') $method = 'GET'; // HEAD = GET sans corps (le serveur retire le corps)
        foreach ($this->routes[$method] ?? [] as [$regex, $handler]) {
            if (preg_match($regex, $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                return (string) $handler($params);
            }
        }
        throw new NotFound($path);
    }
}
