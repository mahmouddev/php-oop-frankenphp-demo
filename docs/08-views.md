# Step 8: Views & Templates

## What Is a View?

A view is the **V** in MVC. It's responsible for **presentation** — turning data into HTML that the browser can render. Views should contain minimal logic (loops and conditionals only).

## The View Class

```php
class View
{
    private string $viewsPath;
    private string $layout = 'layouts/main';
    private bool $useLayout = true;

    public function __construct()
    {
        $this->viewsPath = dirname(__DIR__) . '/Views';
    }
}
```

The views path points to `src/Views/`.

## Rendering a Template

```php
public function render(string $template, array $data = []): string
{
    // Make $data keys available as variables
    extract($data);

    // Capture the template output
    ob_start();
    require $this->viewsPath . '/' . $template . '.php';
    $content = ob_get_clean();

    // Wrap in layout if enabled
    if ($this->useLayout) {
        ob_start();
        require $this->viewsPath . '/' . $this->layout . '.php';
        $content = ob_get_clean();
    }

    return $content;
}
```

**Step by step:**

1. **`extract($data)`** — converts `['title' => 'Hello']` into a `$title` variable
2. **`ob_start()`** — starts output buffering (captures `echo`/HTML output instead of sending it)
3. **`require`** — includes the template file, which executes and produces HTML
4. **`ob_get_clean()`** — captures and returns the buffered output
5. If a layout is enabled, the template's output (`$content`) is injected into the layout

## Template Files

Templates are plain PHP files that mix HTML with PHP:

```php
<!-- src/Views/home/index.php -->
<h1><?= htmlspecialchars($title) ?></h1>
<p><?= htmlspecialchars($message) ?></p>

<ul>
    <?php foreach ($features as $feature): ?>
        <li><?= htmlspecialchars($feature) ?></li>
    <?php endforeach; ?>
</ul>
```

**Key practices:**
- `<?= ... ?>` is shorthand for `<?php echo ... ?>`
- **Always use `htmlspecialchars()`** to prevent XSS (Cross-Site Scripting) attacks
- Use alternative syntax (`foreach: / endforeach;`) for readability in templates

## Layouts

The layout file wraps every page with shared HTML (header, navigation, footer):

```php
<!-- src/Views/layouts/main.php -->
<!DOCTYPE html>
<html>
<head>
    <title>FrankenPHP App</title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Home</a>
            <a href="/about">About</a>
            <a href="/api/users">API</a>
        </nav>
    </header>

    <main>
        <?= $content ?>
    </main>

    <footer>
        Powered by FrankenPHP & Native PHP OOP
    </footer>
</body>
</html>
```

The `$content` variable contains the rendered template output from step 4 of the render process.

## Controlling Layouts

```php
// Render without layout (e.g., for partials or AJAX)
$view->withoutLayout()->render('partials/card', $data);

// Use a different layout
$view->setLayout('admin')->render('dashboard', $data);
```

## Data Flow Summary

```
Controller                    View                         Browser
    |                          |                              |
    |-- render('home/index',   |                              |
    |    ['title' => 'Hi']) -->|                              |
    |                          |-- extract: $title = 'Hi'     |
    |                          |-- render template HTML        |
    |                          |-- wrap in layout              |
    |                          |-- return full HTML -------->  |
```

## Next Step

[Step 9: Docker & FrankenPHP Setup](09-docker.md)
