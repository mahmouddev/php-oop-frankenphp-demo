<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Router
 *
 * HTTP Router that matches incoming requests to registered handlers.
 * Supports dynamic URL parameters, multiple HTTP methods, and middleware.
 *
 * Features:
 * - Route registration for GET, POST, PUT, DELETE methods
 * - Dynamic URL parameters using {param} syntax
 * - Middleware support for cross-cutting concerns
 * - Controller-based and closure-based handlers
 *
 * @package App\Core
 */
class Router
{
    /**
     * Registered routes.
     *
     * @var array<int, array{method: string, path: string, pattern: string, handler: array|callable}>
     */
    private array $routes = [];

    /**
     * Registered middleware functions.
     *
     * @var array<int, callable>
     */
    private array $middlewares = [];

    /**
     * Register a GET route.
     *
     * @param string         $path    The URL path pattern (e.g., '/users/{id}')
     * @param array|callable $handler Controller array or closure
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $router->get('/users', [UserController::class, 'index']);
     * $router->get('/users/{id}', function($request) { ... });
     * ```
     */
    public function get(string $path, array|callable $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register a POST route.
     *
     * @param string         $path    The URL path pattern
     * @param array|callable $handler Controller array or closure
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $router->post('/users', [UserController::class, 'store']);
     * ```
     */
    public function post(string $path, array|callable $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Register a PUT route.
     *
     * @param string         $path    The URL path pattern
     * @param array|callable $handler Controller array or closure
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $router->put('/users/{id}', [UserController::class, 'update']);
     * ```
     */
    public function put(string $path, array|callable $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Register a DELETE route.
     *
     * @param string         $path    The URL path pattern
     * @param array|callable $handler Controller array or closure
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $router->delete('/users/{id}', [UserController::class, 'destroy']);
     * ```
     */
    public function delete(string $path, array|callable $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Add a middleware to the router.
     *
     * Middlewares are executed in order before route handlers.
     * If a middleware returns a Response, the request is short-circuited.
     *
     * @param callable $middleware A function that receives Request and optionally returns Response
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $router->addMiddleware(function(Request $request) {
     *     if (!$request->getHeader('Authorization')) {
     *         return Response::json(['error' => 'Unauthorized'], 401);
     *     }
     *     return null; // Continue to next middleware/handler
     * });
     * ```
     */
    public function addMiddleware(callable $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Add a route to the router.
     *
     * Internal method used by HTTP method shortcuts (get, post, etc.).
     * Converts the path pattern to a regex for matching.
     *
     * @param string         $method  The HTTP method
     * @param string         $path    The URL path pattern
     * @param array|callable $handler The route handler
     *
     * @return self Returns self for method chaining
     */
    private function addRoute(string $method, string $path, array|callable $handler): self
    {
        $pattern = $this->convertToRegex($path);
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
        ];
        return $this;
    }

    /**
     * Convert a route path pattern to a regex.
     *
     * Transforms dynamic segments like {id} into named capture groups
     * that can extract parameter values from URLs.
     *
     * @param string $path The route path pattern (e.g., '/users/{id}')
     *
     * @return string The regex pattern for matching
     *
     * @example
     * ```php
     * // '/users/{id}' becomes '#^/users/(?P<id>[^/]+)$#'
     * ```
     */
    private function convertToRegex(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Dispatch a request to the appropriate handler.
     *
     * Runs all registered middlewares first. If no middleware returns
     * a Response, matches the request against registered routes and
     * calls the appropriate handler.
     *
     * @param Request $request The incoming HTTP request
     *
     * @return Response The response from the handler or 404 if no match
     *
     * @example
     * ```php
     * $request = new Request();
     * $response = $router->dispatch($request);
     * $response->send();
     * ```
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $uri = $request->getUri();

        // Run middlewares
        foreach ($this->middlewares as $middleware) {
            $result = $middleware($request);
            if ($result instanceof Response) {
                return $result;
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $request->setParams($params);

                return $this->callHandler($route['handler'], $request);
            }
        }

        return new Response('Not Found', 404);
    }

    /**
     * Call a route handler.
     *
     * Handles both closure-based handlers and controller-based handlers.
     * For controller handlers, instantiates the controller and calls the method.
     *
     * @param array|callable $handler The handler to call
     * @param Request        $request The request to pass to the handler
     *
     * @return Response The handler's response
     *
     * @example
     * ```php
     * // Closure handler
     * $handler = function(Request $request) { return new Response('OK'); };
     *
     * // Controller handler
     * $handler = [UserController::class, 'show'];
     * ```
     */
    private function callHandler(array|callable $handler, Request $request): Response
    {
        if (is_callable($handler)) {
            $result = $handler($request);
        } else {
            [$controllerClass, $method] = $handler;
            $controller = new $controllerClass();
            $result = $controller->$method($request);
        }

        if ($result instanceof Response) {
            return $result;
        }

        return new Response((string) $result);
    }
}
