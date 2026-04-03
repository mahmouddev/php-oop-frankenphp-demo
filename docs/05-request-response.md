# Step 5: Request & Response

## The Request Class

The Request class wraps PHP's superglobals (`$_SERVER`, `$_GET`, `$_POST`) into a clean, object-oriented interface.

### Why Wrap Superglobals?

Without the Request class:
```php
$method = $_SERVER['REQUEST_METHOD'];
$name = isset($_POST['name']) ? $_POST['name'] : '';
$page = isset($_GET['page']) ? $_GET['page'] : 1;
```

With the Request class:
```php
$method = $request->getMethod();
$name = $request->getBody('name', '');
$page = $request->getQuery('page', 1);
```

**Benefits:**
- Cleaner, more readable code
- Default values built in
- Testable (you can mock a Request object)
- Single place to sanitize input

### Constructor

```php
public function __construct()
{
    $this->method = $_SERVER['REQUEST_METHOD'];
    $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $this->queryParams = $_GET;
    $this->bodyParams = $_POST;
    $this->headers = $this->parseHeaders();
}
```

The URI is parsed with `parse_url()` to strip query strings. `/api/users?page=2` becomes just `/api/users`.

### Reading Request Data

```php
// HTTP method (GET, POST, PUT, DELETE)
$request->getMethod();

// URL path
$request->getUri();        // e.g., "/api/users/42"

// URL parameters from the router (e.g., {id})
$request->getParam('id');  // e.g., "42"

// Query string parameters (?key=value)
$request->getQuery('page', 1);  // default: 1

// POST body data
$request->getBody('email');

// JSON request body
$request->getJson();  // returns decoded array
```

### Detecting AJAX Requests

```php
public function isAjax(): bool
{
    return $this->getHeader('X-Requested-With') === 'XMLHttpRequest';
}
```

---

## The Response Class

The Response class builds and sends HTTP responses back to the client.

### Structure

A Response has three parts:

1. **Status code** (200, 404, 500, etc.)
2. **Headers** (Content-Type, Location, etc.)
3. **Body** (HTML, JSON, or other content)

### Creating Responses

**JSON response:**
```php
Response::json(['users' => $users]);
// Sets Content-Type: application/json
// Encodes data as JSON
```

**HTML response:**
```php
Response::html('<h1>Hello World</h1>');
// Sets Content-Type: text/html
```

**Redirect:**
```php
Response::redirect('/login');
// Sets Location header
// Uses 302 status code
```

**Custom response with status code:**
```php
Response::json(['error' => 'Not Found'], 404);
```

### The `send()` Method

```php
public function send(): void
{
    http_response_code($this->statusCode);

    foreach ($this->headers as $name => $value) {
        header("$name: $value");
    }

    echo $this->content;
}
```

This is the final step in the request lifecycle:

1. Set the HTTP status code
2. Send all headers
3. Output the body content

### Fluent Interface

Response methods return `$this`, allowing chaining:

```php
$response = (new Response())
    ->setStatusCode(200)
    ->setHeader('X-Custom', 'value')
    ->setContent('Hello');
```

## Next Step

[Step 6: Controllers](06-controllers.md)
