<?php
declare(strict_types=1);
class Router
{
    private array $routes = [];
    public function get(string $uri, array $action): void { $this->routes['GET'][$uri] = $action; }
    public function post(string $uri, array $action): void { $this->routes['POST'][$uri] = $action; }
    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? (rtrim($path, '/') ?: '/') : '/';
        $action = $this->routes[strtoupper($method)][$path] ?? null;
        if ($action === null) {
            (new BaseController())->error(404, 'Сторінку не знайдено');
            return;
        }
        [$controller, $handler] = $action;
        (new $controller())->$handler();
    }
}
