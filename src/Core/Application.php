<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\HomeController;
use App\Controllers\ApiController;
use App\Controllers\DbController;

/**
 * Application
 *
 * The main application class that bootstraps and runs the entire application.
 * Implements the Singleton pattern to ensure only one instance exists.
 *
 * @package App\Core
 */
class Application
{
    /**
     * The router instance for handling HTTP requests.
     *
     * @var Router
     */
    private Router $router;

    /**
     * The singleton instance of the Application.
     *
     * @var Application|null
     */
    private static ?Application $instance = null;

    /**
     * Create a new Application instance.
     *
     * Initializes the router and registers all application routes.
     * This constructor is public but getInstance() is preferred.
     */
    public function __construct()
    {
        $this->router = new Router();
        $this->registerRoutes();
    }

    /**
     * Get the singleton instance of the Application.
     *
     * Creates a new instance if one doesn't exist, otherwise returns
     * the existing instance. This ensures only one Application runs.
     *
     * @return self The Application instance
     *
     * @example
     * ```php
     * $app = Application::getInstance();
     * $app->run();
     * ```
     */
    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Register all application routes.
     *
     * Defines the URL patterns and their corresponding handlers.
     * Supports both controller-based routes and closure-based routes.
     *
     * Route types:
     * - Web routes: Return HTML views
     * - API routes: Return JSON responses
     * - Utility routes: Health checks, status endpoints
     *
     * @return void
     */
    private function registerRoutes(): void
    {
        // Web routes
        $this->router->get('/', [HomeController::class, 'index']);
        $this->router->get('/about', [HomeController::class, 'about']);

        // API routes
        $this->router->get('/api/users', [ApiController::class, 'users']);
        $this->router->get('/api/users/{id}', [ApiController::class, 'user']);
        $this->router->post('/api/users', [ApiController::class, 'createUser']);

        // Example: Closure-based route
        $this->router->get('/health', function (Request $request): Response {
            return Response::json([
                'status' => 'ok',
                'timestamp' => date('c'),
                'php_version' => PHP_VERSION,
            ]);
        });

        // Database teaching demos (Phase 1 of the ORM series)
        $this->router->get('/db/raw', [DbController::class, 'raw']);
        $this->router->get('/db/builder', [DbController::class, 'builder']);
    }

    /**
     * Get the router instance.
     *
     * Provides access to the router for adding routes or middlewares
     * outside of the Application class.
     *
     * @return Router The router instance
     *
     * @example
     * ```php
     * $router = Application::getInstance()->getRouter();
     * $router->addMiddleware(function($request) {
     *     // middleware logic
     * });
     * ```
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Run the application.
     *
     * Creates a new Request from the current HTTP request,
     * dispatches it through the router, and sends the response
     * back to the client.
     *
     * This is the main entry point for handling HTTP requests.
     *
     * @return void
     *
     * @example
     * ```php
     * $app = Application::getInstance();
     * $app->run();
     * ```
     */
    public function run(): void
    {
        $request = new Request();
        $response = $this->router->dispatch($request);
        $response->send();
    }
}
