# Step 2: Project Structure & Autoloading

## Directory Layout

```
frankenphp-native/
├── public/
│   └── index.php            # Single entry point (all requests go here)
├── src/
│   ├── Core/                # Framework core classes
│   │   ├── Application.php
│   │   ├── Controller.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Router.php
│   │   └── View.php
│   ├── Controllers/         # Your application controllers
│   │   ├── HomeController.php
│   │   └── ApiController.php
│   ├── Models/              # Data models
│   │   └── User.php
│   └── Views/               # HTML templates
│       ├── layouts/
│       │   └── main.php
│       └── home/
│           ├── index.php
│           └── about.php
├── Caddyfile                # FrankenPHP server config
├── Dockerfile               # Docker build instructions
├── docker-compose.yml       # Docker Compose services
└── composer.json            # PHP dependencies & autoloading
```

## The Single Entry Point

Every HTTP request hits `public/index.php`. This is called the **front controller pattern** — one file handles all incoming requests and delegates to the appropriate code.

```php
// public/index.php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;

$app = Application::getInstance();
$app->run();
```

**Why a single entry point?**

- Centralizes request handling
- Makes routing possible (URLs don't map to individual PHP files)
- Allows middleware to run on every request
- This is how every modern PHP framework works

## PSR-4 Autoloading

Instead of writing `require` or `include` for every class file, we use **Composer's PSR-4 autoloader**.

In `composer.json`:

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

This tells PHP: when you see a class in the `App\` namespace, look for it in the `src/` directory.

**How the mapping works:**

| Class Name | File Path |
|-----------|-----------|
| `App\Core\Router` | `src/Core/Router.php` |
| `App\Controllers\HomeController` | `src/Controllers/HomeController.php` |
| `App\Models\User` | `src/Models/User.php` |

The namespace mirrors the directory structure exactly. When you write `use App\Core\Router;`, PHP automatically loads `src/Core/Router.php`.

## The `vendor/` Directory

When you run `composer install`, Composer:

1. Downloads dependencies (if any) into `vendor/`
2. Generates `vendor/autoload.php` — the autoloader file
3. Creates `composer.lock` to pin exact versions

Both `vendor/` and `composer.lock` are in `.gitignore` because they are generated files. The Docker container runs `composer install` at build time.

## Next Step

[Step 3: The Application Class](03-application.md)
