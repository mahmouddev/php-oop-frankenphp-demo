# Step 3: The Application Class

## What It Does

`Application` is the heart of the framework. It:

1. Creates a single instance of itself (Singleton pattern)
2. Initializes the Router
3. Registers all application routes
4. Receives an HTTP request and dispatches it through the router

## The Singleton Pattern

```php
class Application
{
    private static ?Application $instance = null;

    private function __construct()
    {
        $this->router = new Router();
        $this->registerRoutes();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}
```

**Why Singleton?**

- Only one Application should exist per request
- The `private` constructor prevents creating multiple instances with `new Application()`
- `getInstance()` always returns the same instance

**How it works:**

1. First call to `getInstance()` → creates the instance, stores it in `$instance`
2. Every subsequent call → returns the same stored instance

## Route Registration

Routes are defined in `registerRoutes()`:

```php
private function registerRoutes(): void
{
    // Web routes
    $this->router->get('/', [HomeController::class, 'index']);
    $this->router->get('/about', [HomeController::class, 'about']);

    // API routes
    $this->router->get('/api/users', [ApiController::class, 'users']);
    $this->router->get('/api/users/{id}', [ApiController::class, 'user']);
    $this->router->post('/api/users', [ApiController::class, 'createUser']);

    // Health check
    $this->router->get('/health', function () {
        return Response::json(['status' => 'ok']);
    });
}
```

Each route maps:
- An **HTTP method** (GET, POST, etc.)
- A **URL pattern** (can include dynamic parameters like `{id}`)
- A **handler** (controller method or closure)

## The `run()` Method

```php
public function run(): void
{
    $request = new Request();
    $response = $this->router->dispatch($request);
    $response->send();
}
```

This is the full request lifecycle:

1. **Create a Request** — wraps the raw HTTP data (`$_SERVER`, `$_GET`, `$_POST`)
2. **Dispatch** — the Router finds the matching route and calls its handler
3. **Send** — the Response outputs headers and body to the client

## Next Step

[Step 4: The Router](04-router.md)
