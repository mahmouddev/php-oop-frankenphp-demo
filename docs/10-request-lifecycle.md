# Step 10: Putting It All Together

## The Full Request Lifecycle

When a user visits `http://localhost:8080/api/users/2`, here's exactly what happens:

```
 ┌─────────┐          ┌────────────────┐          ┌─────────────────┐
 │ Browser │          │ FrankenPHP     │          │ PHP Application │
 └────┬────┘          └───────┬────────┘          └────────┬────────┘
      │                       │                            │
      │  GET /api/users/2     │                            │
      │──────────────────────>│                            │
      │                       │                            │
      │                       │  Route to index.php        │
      │                       │───────────────────────────>│
      │                       │                            │
      │                       │                    ┌───────┴────────┐
      │                       │                    │ 1. Load        │
      │                       │                    │    autoloader  │
      │                       │                    │ 2. Create App  │
      │                       │                    │    (singleton) │
      │                       │                    │ 3. Register    │
      │                       │                    │    routes      │
      │                       │                    └───────┬────────┘
      │                       │                            │
      │                       │                    ┌───────┴────────┐
      │                       │                    │ 4. Create      │
      │                       │                    │    Request     │
      │                       │                    │ 5. Dispatch    │
      │                       │                    │    - middleware │
      │                       │                    │    - match URL │
      │                       │                    │    - extract   │
      │                       │                    │      id = 2    │
      │                       │                    └───────┬────────┘
      │                       │                            │
      │                       │                    ┌───────┴────────┐
      │                       │                    │ 6. Controller  │
      │                       │                    │    - getParam  │
      │                       │                    │    - find(2)   │
      │                       │                    │    - json()    │
      │                       │                    └───────┬────────┘
      │                       │                            │
      │                       │                    ┌───────┴────────┐
      │                       │                    │ 7. Response    │
      │                       │                    │    - status 200│
      │                       │                    │    - headers   │
      │                       │                    │    - JSON body │
      │                       │                    └───────┬────────┘
      │                       │                            │
      │                       │  HTTP Response             │
      │                       │<───────────────────────────│
      │                       │                            │
      │  200 {"user": {...}}  │                            │
      │<──────────────────────│                            │
      │                       │                            │
```

## Step-by-Step Walkthrough

### 1. HTTP Request Arrives

The browser sends:
```
GET /api/users/2 HTTP/1.1
Host: localhost:8080
```

FrankenPHP receives it and routes it to `public/index.php`.

### 2. Bootstrap

```php
// public/index.php
require_once __DIR__ . '/../vendor/autoload.php';
$app = Application::getInstance();
```

- Composer's autoloader is loaded
- The Application singleton is created (or retrieved if it already exists)
- The constructor initializes the Router and registers all routes

### 3. Dispatch

```php
$app->run();
// Inside run():
$request = new Request();           // Wraps $_SERVER, $_GET, $_POST
$response = $this->router->dispatch($request);
```

### 4. Route Matching

The Router iterates through registered routes:

```
GET /                    → no match (path doesn't match)
GET /about               → no match
GET /api/users           → no match (exact match fails)
GET /api/users/{id}      → MATCH! params: ['id' => '2']
```

### 5. Controller Execution

```php
// Router calls:
$controller = new ApiController();
$controller->user($request);  // $request now has params['id'] = '2'
```

Inside the controller:
```php
public function user(Request $request): Response
{
    $id = (int) $request->getParam('id');  // 2
    $user = User::find($id);               // ['id' => 2, 'name' => 'Jane Smith', ...]

    if (!$user) {
        return $this->json(['error' => 'User not found'], 404);
    }

    return $this->json(['user' => $user]); // 200 OK
}
```

### 6. Response Sent

```php
$response->send();
// Outputs:
// HTTP/1.1 200 OK
// Content-Type: application/json
// {"user":{"id":2,"name":"Jane Smith","email":"jane@example.com"}}
```

## How the Pieces Connect

```
index.php
  └── Application (singleton)
        └── Router
              ├── Middleware (runs first)
              └── Route Match
                    └── Controller
                          ├── Request (reads input)
                          ├── Model (reads/writes data)
                          ├── View (renders HTML)
                          └── Response (sends output)
```

## What You've Learned

| Concept | Where It Lives |
|---------|---------------|
| Front Controller Pattern | `public/index.php` |
| Singleton Pattern | `Application.php` |
| PSR-4 Autoloading | `composer.json` |
| Routing with Dynamic Params | `Router.php` |
| HTTP Abstraction | `Request.php`, `Response.php` |
| MVC Architecture | Controllers, Models, Views |
| Template Engine with Layouts | `View.php` |
| Middleware | `Router.php` |
| Docker Containerization | `Dockerfile`, `docker-compose.yml` |
| FrankenPHP Configuration | `Caddyfile` |

## Going Further

Ideas for extending this project:

- Add a database connection (PDO/SQLite)
- Implement session-based authentication
- Add form validation
- Create a REST API with full CRUD
- Add unit tests with PHPUnit
- Implement a service container for dependency injection
