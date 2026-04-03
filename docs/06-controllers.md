# Step 6: Controllers

## What Is a Controller?

A controller is the **C** in MVC. It sits between the Router and the Model/View layers:

```
Request → Router → Controller → Model (data) + View (HTML) → Response
```

Controllers handle the **business logic**: they read input from the Request, interact with Models, and return a Response.

## The Base Controller

All controllers extend an abstract `Controller` class that provides helper methods:

```php
abstract class Controller
{
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function html(string $content, int $status = 200): Response
    {
        return Response::html($content, $status);
    }

    protected function view(string $template, array $data = []): Response
    {
        $view = new View();
        $html = $view->render($template, $data);
        return Response::html($html);
    }

    protected function redirect(string $url): Response
    {
        return Response::redirect($url);
    }
}
```

**Why a base class?**

- Avoids repeating `Response::json(...)` and `new View()` in every controller
- Provides a consistent interface: `$this->json()`, `$this->view()`, etc.
- Easy to add shared functionality later (e.g., authentication checks)

## HomeController: Rendering Views

```php
class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('home/index', [
            'title' => 'Welcome to FrankenPHP',
            'message' => 'A modern PHP application...',
            'features' => [
                'Native PHP OOP Architecture',
                'PSR-4 Autoloading',
                // ...
            ],
        ]);
    }

    public function about(Request $request): Response
    {
        return $this->view('home/about', [
            'title' => 'About This Application',
        ]);
    }
}
```

**Key points:**
- Each method receives a `Request` and returns a `Response`
- `$this->view('home/index', $data)` renders the template at `src/Views/home/index.php`
- The `$data` array becomes available as variables in the template

## ApiController: Returning JSON

```php
class ApiController extends Controller
{
    public function users(Request $request): Response
    {
        return $this->json(['users' => User::all()]);
    }

    public function user(Request $request): Response
    {
        $id = (int) $request->getParam('id');
        $user = User::find($id);

        if (!$user) {
            return $this->json(['error' => 'User not found'], 404);
        }

        return $this->json(['user' => $user]);
    }

    public function createUser(Request $request): Response
    {
        $data = $request->getJson();

        if (empty($data['name']) || empty($data['email'])) {
            return $this->json(['error' => 'Name and email are required'], 400);
        }

        $user = User::create($data);
        return $this->json(['user' => $user], 201);
    }
}
```

**Key points:**
- API controllers return JSON instead of HTML
- URL parameters (like `{id}`) are accessed via `$request->getParam('id')`
- Input validation happens in the controller
- Different status codes for different outcomes (200, 201, 400, 404)

## Controller Method Signature

Every controller method follows the same pattern:

```php
public function methodName(Request $request): Response
```

- **Input:** always a `Request` object
- **Output:** always a `Response` object
- This consistency makes the code predictable and testable

## Next Step

[Step 7: Models](07-models.md)
