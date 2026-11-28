<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Router
{
    private PDO $db;
    private array $routes = [];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function get(string $pattern, string $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, string $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, string $handler): void
    {
        $this->routes[] = [$method, '~^' . $pattern . '$~', $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        foreach ($this->routes as [$routeMethod, $regex, $handler]) {
            if ($method !== $routeMethod || !preg_match($regex, $path, $matches)) {
                continue;
            }

            [$controllerName, $action] = explode('@', $handler, 2);
            $class = 'App\\Controllers\\' . $controllerName;
            $file = dirname(__DIR__) . '/Controllers/' . $controllerName . '.php';
            if (!is_file($file)) {
                throw new RuntimeException("Controller file not found: {$controllerName}");
            }
            require_once $file;
            if (!class_exists($class) || !method_exists($class, $action)) {
                throw new RuntimeException("Invalid route handler: {$handler}");
            }

            $controller = new $class($this->db);
            array_shift($matches);
            $arguments = array_map(
                static function (string $value) {
                    return ctype_digit($value) ? (int)$value : $value;
                },
                $matches
            );
            $controller->{$action}(...$arguments);
            return;
        }

        http_response_code(404);
        echo 'Page not found';
    }
}
