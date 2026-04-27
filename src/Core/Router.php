<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function addRoute(string $method, string $path, array $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $path,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method;
        $path   = $request->path;

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = [];
            if ($this->matchPath($route['path'], $path, $params)) {
                $request->setParams($params);
                [$class, $action] = $route['handler'];
                (new $class())->$action($request);
                return;
            }
        }

        // Handle OPTIONS preflight
        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        Response::notFound('Route not found');
    }

    private function matchPath(string $routePath, string $requestPath, array &$params): bool
    {
        // Convert route pattern to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $requestPath, $matches)) {
            return false;
        }

        // Extract param names from route path
        preg_match_all('/\{([a-zA-Z_]+)\}/', $routePath, $keys);

        array_shift($matches); // Remove full match
        $params = array_combine($keys[1], $matches);

        return true;
    }

    public function load(string $routesFile): void
    {
        $router = $this;
        require $routesFile;
    }
}
