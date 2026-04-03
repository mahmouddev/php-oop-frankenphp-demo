<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controller
 *
 * Abstract base controller class that provides common functionality
 * for all application controllers. All controllers should extend this class.
 *
 * Provides helper methods for generating various response types:
 * - JSON responses for API endpoints
 * - HTML responses for web pages
 * - View rendering with templates
 * - Redirects for navigation
 *
 * @package App\Core
 */
abstract class Controller
{
    /**
     * Create a JSON response.
     *
     * Serializes the provided data to JSON format and returns
     * a Response with appropriate Content-Type header.
     *
     * @param mixed $data       The data to serialize to JSON
     * @param int   $statusCode HTTP status code (default: 200)
     *
     * @return Response The JSON response object
     *
     * @example
     * ```php
     * return $this->json(['users' => $users]);
     * return $this->json(['error' => 'Not found'], 404);
     * ```
     */
    protected function json(mixed $data, int $statusCode = 200): Response
    {
        return Response::json($data, $statusCode);
    }

    /**
     * Create an HTML response.
     *
     * Returns a Response with the provided HTML content and
     * appropriate Content-Type header for HTML.
     *
     * @param string $content    The HTML content to send
     * @param int    $statusCode HTTP status code (default: 200)
     *
     * @return Response The HTML response object
     *
     * @example
     * ```php
     * return $this->html('<h1>Hello World</h1>');
     * return $this->html('<h1>Error</h1>', 500);
     * ```
     */
    protected function html(string $content, int $statusCode = 200): Response
    {
        return Response::html($content, $statusCode);
    }

    /**
     * Render a view template and return as HTML response.
     *
     * Loads the specified template file, passes the data to it,
     * and returns the rendered content as an HTML response.
     * Templates are located in src/Views directory.
     *
     * @param string $template The template path relative to Views directory
     *                         (without .php extension)
     * @param array  $data     Associative array of data to pass to the template
     *
     * @return Response The rendered HTML response
     *
     * @example
     * ```php
     * return $this->view('home/index', ['title' => 'Welcome']);
     * return $this->view('users/show', ['user' => $user]);
     * ```
     */
    protected function view(string $template, array $data = []): Response
    {
        $view = new View();
        $content = $view->render($template, $data);
        return Response::html($content);
    }

    /**
     * Create a redirect response.
     *
     * Returns a Response with Location header set to redirect
     * the client to a different URL.
     *
     * @param string $url        The URL to redirect to
     * @param int    $statusCode HTTP redirect status code (default: 302)
     *                           Use 301 for permanent redirects
     *
     * @return Response The redirect response object
     *
     * @example
     * ```php
     * return $this->redirect('/login');
     * return $this->redirect('/new-page', 301);
     * ```
     */
    protected function redirect(string $url, int $statusCode = 302): Response
    {
        return Response::redirect($url, $statusCode);
    }
}
