<?php

declare(strict_types=1);

namespace App\Services\Router;

use App\Middleware\Middleware;

class RouterService
{
    /** @var array<int, array{method: string, uri: string, controller: string, action: string, middleware: list<class-string<Middleware>>}> */
    private static array $routes = [];

    /** @var array<string, string> */
    private static array $params = [];

    private static string $controllerNamespace = 'App\Controllers\\';

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function add(string $uri, string $controller, string $action, string $method = 'GET', array $middleware = []): void
    {
        self::$routes[] = [
            'method' => $method,
            'uri' => $uri,
            'controller' => $controller,
            'action' => $action,
            'middleware' => $middleware,
        ];
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function get(string $uri, string $controller, string $action, array $middleware = []): void
    {
        self::add($uri, $controller, $action, 'GET', $middleware);
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function post(string $uri, string $controller, string $action, array $middleware = []): void
    {
        self::add($uri, $controller, $action, 'POST', $middleware);
    }

    /**
     * @param  array{method: string, uri: string, controller: string, action: string, middleware: list<class-string<Middleware>>}  $route
     */
    private static function handleDynamicRoute(array $route, string $requestURI): bool
    {
        // Route has dynamic segments, check if it matches
        $request_path = explode('/', trim($requestURI, '/'));
        $uri = explode('/', trim($route['uri'], '/'));
        $url_found = false;

        if (count($uri) == count($request_path)) {
            $url_found = true;
            for ($i = 0; $i < count($uri); $i++) {
                if (strpos($uri[$i], '{') !== false) {
                    $key = trim($uri[$i], '{}');
                    self::$params[$key] = $request_path[$i];
                } elseif ($uri[$i] != $request_path[$i]) {
                    $url_found = false;
                    break;
                }
            }
        } else {
            $url_found = false;
        }

        return $url_found;
    }

    /**
     * @return array<int, array{method: string, uri: string, controller: string, action: string, middleware: list<class-string<Middleware>>}>
     */
    private static function separateRoutes(): array
    {
        // Separate static and dynamic routes
        $staticRoutes = [];
        $dynamicRoutes = [];

        foreach (self::$routes as $route) {
            if (strpos($route['uri'], '{') !== false) {
                // Route contains dynamic segments
                $dynamicRoutes[] = $route;
            } else {
                // Route is static
                $staticRoutes[] = $route;
            }
        }

        // Merge static and dynamic routes, placing dynamic routes at the end
        return array_merge($staticRoutes, $dynamicRoutes);
    }

    public static function handle(): void
    {
        $requestURI = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '/';
        $requestMethod = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? $_SERVER['REQUEST_METHOD']
            : 'GET';

        // Sort routes with dynamic segments moved to the end
        $routes = self::separateRoutes();

        try {
            foreach ($routes as $route) {
                if ($route['method'] == $requestMethod) {
                    // Check for exact match
                    if ('/'.$route['uri'] === $requestURI) {
                        $url_found = true;
                    } else {
                        // Route has dynamic segments, check if it matches
                        $url_found = self::handleDynamicRoute($route, $requestURI);
                    }

                    if ($url_found) {
                        self::handleRoute($route);

                        return;
                    }
                }
            }

            throw new \Exception('404 - Page not found');
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }

    /**
     * @param  array{method: string, uri: string, controller: string, action: string, middleware: list<class-string<Middleware>>}  $route
     */
    private static function handleRoute(array $route): void
    {
        // Handle middleware
        foreach ($route['middleware'] as $middleware) {
            $middlewareClass = new $middleware;
            $middlewareClass->handle();
        }

        // Get controller class and action method
        $controllerClass = self::$controllerNamespace.$route['controller'];
        $action = $route['action'];

        // Instantiate controller
        $controller = new $controllerClass;

        // Get method parameters
        $reflectionMethod = new \ReflectionMethod($controller, $action);
        $methodParameters = $reflectionMethod->getParameters();
        $parameters = [];

        foreach ($methodParameters as $parameter) {
            $paramName = $parameter->getName();
            if (isset(self::$params[$paramName])) {
                $parameters[] = self::$params[$paramName];
            } else {
                $parameters[] = null;
            }
        }

        // Call action method with parameters
        $reflectionMethod->invokeArgs($controller, $parameters);
    }
}
