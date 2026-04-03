<?php

declare(strict_types=1);

namespace App\Core;

/**
 * View
 *
 * Template rendering engine that supports layouts and data passing.
 * Renders PHP template files with variable extraction and optional
 * layout wrapping.
 *
 * Features:
 * - PHP-based templates for maximum flexibility
 * - Layout support for consistent page structure
 * - Data extraction for clean template syntax
 * - Fluent interface for configuration
 *
 * @package App\Core
 */
class View
{
    /**
     * Path to the views directory.
     *
     * @var string
     */
    private string $viewPath;

    /**
     * Path to the layouts directory.
     *
     * @var string
     */
    private string $layoutPath;

    /**
     * Current layout name (null for no layout).
     *
     * @var string|null
     */
    private ?string $layout = 'main';

    /**
     * Create a new View instance.
     *
     * Initializes paths to the Views and layouts directories
     * relative to the src directory.
     */
    public function __construct()
    {
        $this->viewPath = dirname(__DIR__) . '/Views/';
        $this->layoutPath = $this->viewPath . 'layouts/';
    }

    /**
     * Disable layout wrapping for this view.
     *
     * Useful for partial views, AJAX responses, or API endpoints
     * that don't need the full HTML layout.
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $view = new View();
     * $content = $view->withoutLayout()->render('partials/user-card', $data);
     * ```
     */
    public function withoutLayout(): self
    {
        $this->layout = null;
        return $this;
    }

    /**
     * Set a custom layout for this view.
     *
     * Layouts are located in src/Views/layouts directory.
     * The layout file receives the rendered content as $content variable.
     *
     * @param string $layout The layout name (without .php extension)
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $view = new View();
     * $content = $view->setLayout('admin')->render('admin/dashboard', $data);
     * ```
     */
    public function setLayout(string $layout): self
    {
        $this->layout = $layout;
        return $this;
    }

    /**
     * Render a template with data.
     *
     * Loads the template file, extracts data variables into scope,
     * renders the template, and optionally wraps it in a layout.
     *
     * Template variables are available directly by name:
     * - Data: ['title' => 'Hello'] becomes $title in template
     * - In layouts, $content contains the rendered template
     *
     * @param string               $template The template path relative to Views directory
     *                                       (without .php extension)
     * @param array<string, mixed> $data     Associative array of data to pass to template
     *
     * @return string The rendered HTML content
     *
     * @throws \RuntimeException If the template file is not found
     *
     * @example
     * ```php
     * $view = new View();
     *
     * // Simple render with layout
     * $html = $view->render('home/index', ['title' => 'Welcome']);
     *
     * // Render without layout
     * $partial = $view->withoutLayout()->render('partials/card', $cardData);
     *
     * // Render with custom layout
     * $admin = $view->setLayout('admin')->render('admin/users', $users);
     * ```
     */
    public function render(string $template, array $data = []): string
    {
        $templateFile = $this->viewPath . $template . '.php';

        if (!file_exists($templateFile)) {
            throw new \RuntimeException("View template not found: {$template}");
        }

        extract($data);

        ob_start();
        include $templateFile;
        $content = ob_get_clean();

        if ($this->layout !== null) {
            $layoutFile = $this->layoutPath . $this->layout . '.php';
            if (file_exists($layoutFile)) {
                ob_start();
                include $layoutFile;
                $content = ob_get_clean();
            }
        }

        return $content;
    }
}
