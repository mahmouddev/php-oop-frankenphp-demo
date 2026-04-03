<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Response
 *
 * HTTP Response class that encapsulates the response data to be sent to the client.
 * Provides a fluent interface for building responses and static factory methods
 * for common response types (JSON, HTML, redirects).
 *
 * @package App\Core
 */
class Response
{
    /**
     * The response body content.
     *
     * @var string
     */
    private string $content;

    /**
     * The HTTP status code.
     *
     * @var int
     */
    private int $statusCode;

    /**
     * The response headers.
     *
     * @var array<string, string>
     */
    private array $headers = [];

    /**
     * Create a new Response instance.
     *
     * @param string $content    The response body content (default: '')
     * @param int    $statusCode The HTTP status code (default: 200)
     * @param array  $headers    Associative array of headers (default: [])
     *
     * @example
     * ```php
     * $response = new Response('Hello World', 200, ['Content-Type' => 'text/plain']);
     * ```
     */
    public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
    {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    /**
     * Set the response body content.
     *
     * @param string $content The response body
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $response->setContent('<h1>Updated Content</h1>');
     * ```
     */
    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    /**
     * Set the HTTP status code.
     *
     * @param int $statusCode The HTTP status code (100-599)
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $response->setStatusCode(404);
     * ```
     */
    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    /**
     * Set a response header.
     *
     * If the header already exists, it will be overwritten.
     *
     * @param string $name  The header name
     * @param string $value The header value
     *
     * @return self Returns self for method chaining
     *
     * @example
     * ```php
     * $response->setHeader('X-Custom-Header', 'value');
     * $response->setHeader('Cache-Control', 'no-cache');
     * ```
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Get the response body content.
     *
     * @return string The response body
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Get the HTTP status code.
     *
     * @return int The HTTP status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get all response headers.
     *
     * @return array<string, string> The response headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Send the response to the client.
     *
     * Sets the HTTP status code, sends all headers, and outputs
     * the response body. This method should only be called once
     * per request.
     *
     * @return void
     *
     * @example
     * ```php
     * $response = Response::json(['status' => 'ok']);
     * $response->send();
     * ```
     */
    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        echo $this->content;
    }

    /**
     * Create a JSON response.
     *
     * Factory method that creates a Response with JSON-encoded data
     * and appropriate Content-Type header.
     *
     * @param mixed $data       The data to encode as JSON
     * @param int   $statusCode The HTTP status code (default: 200)
     *
     * @return self A new Response instance with JSON content
     *
     * @example
     * ```php
     * return Response::json(['users' => $users]);
     * return Response::json(['error' => 'Not found'], 404);
     * ```
     */
    public static function json(mixed $data, int $statusCode = 200): self
    {
        return new self(
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            $statusCode,
            ['Content-Type' => 'application/json']
        );
    }

    /**
     * Create an HTML response.
     *
     * Factory method that creates a Response with HTML content
     * and appropriate Content-Type header.
     *
     * @param string $content    The HTML content
     * @param int    $statusCode The HTTP status code (default: 200)
     *
     * @return self A new Response instance with HTML content
     *
     * @example
     * ```php
     * return Response::html('<h1>Hello World</h1>');
     * return Response::html($renderedTemplate);
     * ```
     */
    public static function html(string $content, int $statusCode = 200): self
    {
        return new self(
            $content,
            $statusCode,
            ['Content-Type' => 'text/html; charset=utf-8']
        );
    }

    /**
     * Create a redirect response.
     *
     * Factory method that creates a Response with Location header
     * to redirect the client to a different URL.
     *
     * @param string $url        The URL to redirect to
     * @param int    $statusCode The HTTP redirect code (default: 302)
     *                           Use 301 for permanent redirects
     *                           Use 302 for temporary redirects
     *                           Use 303 for POST-redirect-GET pattern
     *
     * @return self A new Response instance with redirect headers
     *
     * @example
     * ```php
     * return Response::redirect('/login');
     * return Response::redirect('/new-url', 301);
     * ```
     */
    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self('', $statusCode, ['Location' => $url]);
    }
}
