<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Request
 *
 * HTTP Request wrapper class that encapsulates all request data.
 * Provides a clean interface to access query parameters, POST data,
 * headers, and route parameters.
 *
 * @package App\Core
 */
class Request
{
    /**
     * Route parameters extracted from the URL pattern.
     *
     * @var array<string, string>
     */
    private array $params = [];

    /**
     * Query string parameters ($_GET).
     *
     * @var array<string, mixed>
     */
    private array $query;

    /**
     * POST body data ($_POST).
     *
     * @var array<string, mixed>
     */
    private array $body;

    /**
     * Server variables ($_SERVER).
     *
     * @var array<string, mixed>
     */
    private array $server;

    /**
     * Parsed HTTP headers.
     *
     * @var array<string, string>
     */
    private array $headers;

    /**
     * Create a new Request instance.
     *
     * Automatically captures data from PHP superglobals:
     * $_GET, $_POST, and $_SERVER.
     */
    public function __construct()
    {
        $this->query = $_GET;
        $this->body = $_POST;
        $this->server = $_SERVER;
        $this->headers = $this->parseHeaders();
    }

    /**
     * Parse HTTP headers from server variables.
     *
     * Extracts headers from $_SERVER variables that start with 'HTTP_'
     * and converts them to a normalized format.
     *
     * @return array<string, string> Parsed headers
     */
    private function parseHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', substr($key, 5));
                $headers[$name] = $value;
            }
        }
        return $headers;
    }

    /**
     * Get the HTTP request method.
     *
     * @return string The HTTP method (GET, POST, PUT, DELETE, etc.)
     *
     * @example
     * ```php
     * if ($request->getMethod() === 'POST') {
     *     // Handle POST request
     * }
     * ```
     */
    public function getMethod(): string
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * Get the request URI path (without query string).
     *
     * @return string The URI path (e.g., '/users/123')
     *
     * @example
     * ```php
     * $uri = $request->getUri(); // Returns '/api/users'
     * ```
     */
    public function getUri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $position = strpos($uri, '?');
        if ($position !== false) {
            $uri = substr($uri, 0, $position);
        }
        return $uri;
    }

    /**
     * Get query string parameter(s).
     *
     * If no key is provided, returns all query parameters.
     * If key is provided, returns that specific value or default.
     *
     * @param string|null $key     The query parameter key (optional)
     * @param mixed       $default Default value if key not found
     *
     * @return mixed The query value, all query params, or default
     *
     * @example
     * ```php
     * $page = $request->getQuery('page', 1);
     * $allParams = $request->getQuery();
     * ```
     */
    public function getQuery(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    /**
     * Get POST body parameter(s).
     *
     * If no key is provided, returns all POST parameters.
     * If key is provided, returns that specific value or default.
     *
     * @param string|null $key     The POST parameter key (optional)
     * @param mixed       $default Default value if key not found
     *
     * @return mixed The POST value, all POST params, or default
     *
     * @example
     * ```php
     * $email = $request->getBody('email');
     * $formData = $request->getBody();
     * ```
     */
    public function getBody(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }
        return $this->body[$key] ?? $default;
    }

    /**
     * Get JSON data from request body.
     *
     * Reads the raw request body and decodes it as JSON.
     * Useful for API endpoints that receive JSON payloads.
     *
     * @return array<string, mixed> Decoded JSON data or empty array
     *
     * @example
     * ```php
     * $data = $request->getJson();
     * $name = $data['name'] ?? null;
     * ```
     */
    public function getJson(): array
    {
        $content = file_get_contents('php://input');
        return json_decode($content, true) ?? [];
    }

    /**
     * Get an HTTP header value.
     *
     * Header names are case-insensitive and can use either
     * hyphens or underscores.
     *
     * @param string $name    The header name
     * @param mixed  $default Default value if header not found
     *
     * @return mixed The header value or default
     *
     * @example
     * ```php
     * $contentType = $request->getHeader('Content-Type');
     * $auth = $request->getHeader('Authorization');
     * ```
     */
    public function getHeader(string $name, mixed $default = null): mixed
    {
        $name = strtoupper(str_replace('-', '_', $name));
        return $this->headers[$name] ?? $default;
    }

    /**
     * Get all route parameters.
     *
     * Route parameters are extracted from URL patterns like '/users/{id}'.
     *
     * @return array<string, string> All route parameters
     *
     * @example
     * ```php
     * // For route '/users/{id}/posts/{postId}'
     * $params = $request->getParams();
     * // Returns ['id' => '123', 'postId' => '456']
     * ```
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Get a specific route parameter.
     *
     * @param string $key     The parameter name
     * @param mixed  $default Default value if parameter not found
     *
     * @return mixed The parameter value or default
     *
     * @example
     * ```php
     * // For route '/users/{id}'
     * $userId = $request->getParam('id');
     * ```
     */
    public function getParam(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    /**
     * Set route parameters.
     *
     * Called by the Router when a route with parameters is matched.
     *
     * @param array<string, string> $params The route parameters
     *
     * @return void
     */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    /**
     * Check if the request is an AJAX request.
     *
     * Detects AJAX requests by checking for the X-Requested-With header
     * set by most JavaScript libraries (jQuery, Axios, etc.).
     *
     * @return bool True if request is AJAX, false otherwise
     *
     * @example
     * ```php
     * if ($request->isAjax()) {
     *     return $this->json($data);
     * }
     * return $this->view('page', $data);
     * ```
     */
    public function isAjax(): bool
    {
        return $this->getHeader('X-Requested-With') === 'XMLHttpRequest';
    }
}
