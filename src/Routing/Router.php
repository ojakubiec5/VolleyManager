<?php

declare(strict_types=1);

namespace App\Routing;

class Router
{
    private array $routes = [];

    public function addRoute(string $method, string $pattern, callable|array $handler): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }

    public function dispatch(Request $request): Response
    {
        $reqMethod = $request->getMethod();
        $reqPath = $request->getPath();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $reqMethod) {
                continue;
            }

            $regexPattern = preg_replace('/\{([a-zA-Z0-9_]+):([^}]+)\}/', '(?P<$1>$2)', $route['pattern']);
            $regex = '#^' . $regexPattern . '$#';

            if (preg_match($regex, $reqPath, $matches)) {
                $params = array_filter($matches, '\is_string', ARRAY_FILTER_USE_KEY);

                if (isset($params['id']) && (!is_numeric($params['id']) || (int)$params['id'] <= 0)) {
                    return Response::json(['error' => 'Bad Request: Invalid ID parameter'], 400);
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $method] = $handler;
                    $controller = new $class();
                    return $controller->$method($request, $params);
                }

                return $handler($request, $params);
            }
        }

        return Response::json(['error' => 'Route Not Found'], 404);
    }
}