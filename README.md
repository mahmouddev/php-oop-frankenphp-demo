# FrankenPHP Native PHP Application

A modern PHP application built with native OOP architecture, running on FrankenPHP with Docker. An educational project demonstrating how to build PHP apps from scratch without frameworks.

## What You'll Learn

- How to structure a PHP application using the MVC pattern without any framework
- PSR-4 autoloading with Composer
- Building core components (Router, Request, Response, View) from scratch
- Running PHP applications on FrankenPHP (a modern PHP app server built on Caddy)
- Containerizing PHP applications with Docker

## Documentation

Step-by-step guides explaining every concept in the project:

1. [Introduction](docs/01-introduction.md) — What this project is and why
2. [Project Structure & Autoloading](docs/02-project-structure.md) — Directory layout, PSR-4, front controller
3. [The Application Class](docs/03-application.md) — Singleton pattern, bootstrap, route registration
4. [The Router](docs/04-router.md) — URL matching, dynamic parameters, middleware
5. [Request & Response](docs/05-request-response.md) — HTTP abstraction layer
6. [Controllers](docs/06-controllers.md) — Base controller, web & API controllers
7. [Models](docs/07-models.md) — Data layer and CRUD operations
8. [Views & Templates](docs/08-views.md) — Template rendering, layouts, output buffering
9. [Docker & FrankenPHP Setup](docs/09-docker.md) — Dockerfile, Caddyfile, Docker Compose
10. [Putting It All Together](docs/10-request-lifecycle.md) — Full request lifecycle walkthrough

## Features

- Native PHP 8.2+ OOP architecture
- MVC pattern implementation
- PSR-4 autoloading via Composer
- FrankenPHP application server (built on Caddy)
- Docker containerization
- Template engine with layout support
- Simple routing with dynamic parameters
- Middleware support

## Project Structure

```
frankenphp-native/
├── public/
│   └── index.php           # Application entry point
├── src/
│   ├── Core/               # Framework core classes
│   │   ├── Application.php # Main bootstrap class
│   │   ├── Controller.php  # Base controller
│   │   ├── Request.php     # HTTP request wrapper
│   │   ├── Response.php    # HTTP response builder
│   │   ├── Router.php      # URL routing
│   │   └── View.php        # Template engine
│   ├── Controllers/        # Application controllers
│   │   ├── HomeController.php
│   │   └── ApiController.php
│   ├── Models/             # Data models
│   │   └── User.php
│   └── Views/              # Template files
│       ├── layouts/
│       │   └── main.php
│       └── home/
│           ├── index.php
│           └── about.php
├── Caddyfile               # FrankenPHP/Caddy configuration
├── Dockerfile              # Docker build configuration
├── docker-compose.yml      # Docker Compose services
├── composer.json           # PHP dependencies
└── .gitignore              # Git ignore (vendor/, composer.lock)
```

> **Note:** Dependencies are installed inside the container at startup. No `vendor/` or `composer.lock` on the host.

## Prerequisites

- Basic PHP knowledge
- Understanding of HTML/CSS
- Docker & Docker Compose installed on your machine

## Quick Start

1. **Clone the repository**
   ```bash
   git clone git@github.com:mahmouddev/php-oop-frankenphp-demo.git
   cd php-oop-frankenphp-demo
   ```

2. **Start the application**
   ```bash
   docker compose up -d
   ```

3. **Access the application**
   - Web: http://localhost:8080
   - API: http://localhost:8080/api/users
   - Health: http://localhost:8080/health

## Docker Commands

| Command | Description |
|---------|-------------|
| `docker compose up -d` | Start containers in background |
| `docker compose up --build` | Rebuild and start containers |
| `docker compose down` | Stop containers |
| `docker compose logs -f` | View container logs |
| `docker compose exec app sh` | Shell into container |

### Development Mode (with hot reload)

```bash
docker compose --profile dev up dev -d
```

> Uses `--watch` flag for automatic reloading when PHP files change.

## Available Routes

| Method | Path | Description |
|--------|------|-------------|
| GET | `/` | Home page |
| GET | `/about` | About page |
| GET | `/api/users` | Get all users (JSON) |
| GET | `/api/users/{id}` | Get user by ID (JSON) |
| GET | `/health` | Health check endpoint |

## Core Components

### Application

Singleton bootstrap class that initializes the router and handles requests.

```php
$app = Application::getInstance();
$app->run();
```

### Router

Register routes with dynamic parameters and middleware support.

```php
$router->get('/users/{id}', [UserController::class, 'show']);
$router->post('/users', [UserController::class, 'store']);

$router->addMiddleware(function(Request $request) {
    // Authentication logic
});
```

### Controllers

Extend the base `Controller` class for response helpers.

```php
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->json(['users' => $users]);
    }

    public function show(Request $request): Response
    {
        $id = $request->getParam('id');
        return $this->view('users/show', ['user' => $user]);
    }
}
```

### Request

Access HTTP request data cleanly.

```php
$method = $request->getMethod();
$uri = $request->getUri();
$id = $request->getParam('id');
$page = $request->getQuery('page', 1);
$email = $request->getBody('email');
$data = $request->getJson();
```

### Response

Create various response types.

```php
Response::json(['data' => $data]);
Response::html('<h1>Hello</h1>');
Response::redirect('/login');
```

### View

Render templates with layouts.

```php
$view = new View();
$html = $view->render('home/index', ['title' => 'Welcome']);

// Without layout
$partial = $view->withoutLayout()->render('partials/card', $data);

// Custom layout
$admin = $view->setLayout('admin')->render('dashboard', $data);
```

## Adding New Routes

Edit `src/Core/Application.php` in the `registerRoutes()` method:

```php
private function registerRoutes(): void
{
    // Add your routes here
    $this->router->get('/products', [ProductController::class, 'index']);
    $this->router->post('/products', [ProductController::class, 'store']);
}
```

## Creating Controllers

Create a new controller in `src/Controllers/`:

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->json(['products' => []]);
    }
}
```

## Creating Views

Add template files in `src/Views/`:

```php
<!-- src/Views/products/index.php -->
<h1><?= htmlspecialchars($title) ?></h1>
<ul>
    <?php foreach ($products as $product): ?>
        <li><?= htmlspecialchars($product['name']) ?></li>
    <?php endforeach; ?>
</ul>
```

## License

MIT
