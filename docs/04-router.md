# Step 4: The Router

## What It Does

The Router is responsible for:

1. Storing route definitions (method + URL pattern + handler)
2. Matching incoming requests to the correct route
3. Extracting dynamic parameters from the URL
4. Running middleware before the handler
5. Calling the handler and returning a Response

## Registering Routes

```php
class Router
{
    private array $routes = [];
    private array $middlewares = [];

    public function get(string $path, $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
        ];
    }
}
```

Routes are stored as simple arrays. Each entry contains the HTTP method, the URL pattern, and the handler.

## Dynamic URL Parameters

URLs can contain dynamic segments wrapped in `{braces}`:

```
/api/users/{id}
```

The router converts this pattern into a **regular expression**:

```php
private function matchPath(string $pattern, string $uri): array|false
{
    $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
    $regex = '#^' . $regex . '$#';

    if (preg_match($regex, $uri, $matches)) {
        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    return false;
}
```

**Step by step:**

1. `/api/users/{id}` becomes the regex `/api/users/(?P<id>[^/]+)`
2. When a request comes in for `/api/users/42`, the regex matches
3. `$matches` contains `['id' => '42']`
4. These parameters are injected into the Request object

## The Dispatch Method

```php
public function dispatch(Request $request): Response
{
    // Run middleware first
    foreach ($this->middlewares as $middleware) {
        $result = $middleware($request);
        if ($result instanceof Response) {
            return $result;
        }
    }

    // Find matching route
    foreach ($this->routes as $route) {
        if ($route['method'] !== $request->getMethod()) {
            continue;
        }

        $params = $this->matchPath($route['path'], $request->getUri());
        if ($params === false) {
            continue;
        }

        $request->setParams($params);
        return $this->callHandler($route['handler'], $request);
    }

    // No route matched
    return Response::json(['error' => 'Not Found'], 404);
}
```

**Flow:**

1. Run all middleware — if any returns a Response, stop (e.g., authentication failure)
2. Loop through registered routes looking for a match on method + URL
3. If found, extract URL parameters and call the handler
4. If no route matches, return a 404 response

## Calling Handlers

A handler can be either a **closure** or a **controller method**:

```php
private function callHandler($handler, Request $request): Response
{
    // Closure: call it directly
    if ($handler instanceof \Closure) {
        return $handler($request);
    }

    // Controller: [ClassName, 'methodName']
    [$controllerClass, $method] = $handler;
    $controller = new $controllerClass();
    return $controller->$method($request);
}
```

When the handler is `[HomeController::class, 'index']`:
1. `$controllerClass` = `App\Controllers\HomeController`
2. A new instance is created: `new HomeController()`
3. The method is called: `$controller->index($request)`

## Middleware

Middleware runs **before** the route handler. It can inspect or modify the request, or short-circuit the response entirely.

```php
$router->addMiddleware(function(Request $request) {
    // Log every request
    error_log($request->getMethod() . ' ' . $request->getUri());

    // Return null to continue, or a Response to stop
    return null;
});
```

## Next Step

[Step 5: Request & Response](05-request-response.md)
