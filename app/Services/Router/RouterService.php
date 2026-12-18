<?php

declare(strict_types=1);

namespace App\Services\Router;

use App\Middleware\Middleware;
use ReflectionMethod;
use RuntimeException;
use Throwable;

class RouterService
{
    /**
     * @var list<array{
     *     method: string,
     *     uri: string,
     *     controller: string,
     *     action: string,
     *     middleware: list<class-string<Middleware>>
     * }>
     */
    private static array $routes = [];

    /** @var array<string, string> */
    private static array $params = [];

    private static string $controllerNamespace = 'App\Controllers\\';

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function add(
        string $uri,
        string $controller,
        string $action,
        string $method = 'GET',
        array $middleware = []
    ): void {
        self::$routes[] = [
            'method' => strtoupper($method),
            'uri' => trim($uri, '/'),
            'controller' => $controller,
            'action' => $action,
            'middleware' => $middleware,
        ];
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function get(
        string $uri,
        string $controller,
        string $action,
        array $middleware = []
    ): void {
        self::add($uri, $controller, $action, 'GET', $middleware);
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function post(
        string $uri,
        string $controller,
        string $action,
        array $middleware = []
    ): void {
        self::add($uri, $controller, $action, 'POST', $middleware);
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function put(
        string $uri,
        string $controller,
        string $action,
        array $middleware = []
    ): void {
        self::add($uri, $controller, $action, 'PUT', $middleware);
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function patch(
        string $uri,
        string $controller,
        string $action,
        array $middleware = []
    ): void {
        self::add($uri, $controller, $action, 'PATCH', $middleware);
    }

    /**
     * @param  list<class-string<Middleware>>  $middleware
     */
    public static function delete(
        string $uri,
        string $controller,
        string $action,
        array $middleware = []
    ): void {
        self::add($uri, $controller, $action, 'DELETE', $middleware);
    }

    /**
     * @param array{
     *     method: string,
     *     uri: string,
     *     controller: string,
     *     action: string,
     *     middleware: list<class-string<Middleware>>
     * } $route
     */
    private static function matches(
        array $route,
        string $requestURI
    ): bool {
        $routeSegments = explode('/', $route['uri']);
        $requestSegments = explode('/', trim($requestURI, '/'));

        if ($route['uri'] === '') {
            $routeSegments = [];
        }

        if ($requestURI === '/') {
            $requestSegments = [];
        }

        if (count($routeSegments) !== count($requestSegments)) {
            return false;
        }

        $params = [];

        foreach ($routeSegments as $index => $segment) {
            $requestSegment = $requestSegments[$index];

            if (
                str_starts_with($segment, '{') &&
                str_ends_with($segment, '}')
            ) {
                $key = substr($segment, 1, -1);

                if ($key === '' || $requestSegment === '') {
                    return false;
                }

                $params[$key] = rawurldecode($requestSegment);

                continue;
            }

            if ($segment !== $requestSegment) {
                return false;
            }
        }

        self::$params = $params;

        return true;
    }

    /**
     * @return list<array{
     *     method: string,
     *     uri: string,
     *     controller: string,
     *     action: string,
     *     middleware: list<class-string<Middleware>>
     * }>
     */
    private static function separateRoutes(): array
    {
        $staticRoutes = [];
        $dynamicRoutes = [];

        foreach (self::$routes as $route) {
            if (str_contains($route['uri'], '{')) {
                $dynamicRoutes[] = $route;
            } else {
                $staticRoutes[] = $route;
            }
        }

        return array_merge($staticRoutes, $dynamicRoutes);
    }

    public static function handle(): void
    {
        $requestURI = $_SERVER['REQUEST_URI'] ?? '/';
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (! is_string($requestURI) || ! is_string($requestMethod)) {
            http_response_code(400);
            echo '400 - Bad Request';

            return;
        }

        // Remove query string and normalize the path.
        $path = parse_url($requestURI, PHP_URL_PATH);

        if (! is_string($path)) {
            http_response_code(400);
            echo '400 - Bad Request';

            return;
        }

        $path = rawurldecode($path);
        $requestMethod = strtoupper($requestMethod);

        self::$params = [];

        try {
            foreach (self::separateRoutes() as $route) {
                if ($route['method'] !== $requestMethod) {
                    continue;
                }

                if (! self::matches($route, trim($path, '/') === '' ? '/' : $path)) {
                    continue;
                }

                self::handleRoute($route);

                return;
            }

            http_response_code(404);
            echo '404 - Page not found';

        } catch (Throwable $e) {
            http_response_code(500);
            echo '500 - Internal Server Error';
        }
    }

    /**
     * @param array{
     *     method: string,
     *     uri: string,
     *     controller: string,
     *     action: string,
     *     middleware: list<class-string<Middleware>>
     * } $route
     */
    private static function handleRoute(array $route): void
    {
        foreach ($route['middleware'] as $middleware) {
            $middlewareClass = new $middleware;
            $middlewareClass->handle();
        }

        $controllerClass = self::$controllerNamespace.$route['controller'];

        if (! class_exists($controllerClass)) {
            throw new RuntimeException('Controller not found.');
        }

        $controller = new $controllerClass;

        $reflectionMethod = new ReflectionMethod(
            $controller,
            $route['action']
        );

        if (! $reflectionMethod->isPublic()) {
            throw new RuntimeException('Controller action must be public.');
        }

        $parameters = [];

        foreach ($reflectionMethod->getParameters() as $parameter) {
            $paramName = $parameter->getName();

            if (array_key_exists($paramName, self::$params)) {
                $parameters[] = self::$params[$paramName];
            } elseif ($parameter->isDefaultValueAvailable()) {
                $parameters[] = $parameter->getDefaultValue();
            } else {
                throw new RuntimeException(
                    'Missing route parameter: '.$paramName
                );
            }
        }

        $reflectionMethod->invokeArgs($controller, $parameters);
    }
}
