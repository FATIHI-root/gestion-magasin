<?php

/**
 * Routeur HTTP minimaliste.
 * Supporte les paramètres dynamiques : /products/:id
 */
class Router
{
    private array   $routes = [];
    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function get(string $path, string $controller, string $method): void
    {
        $this->routes[] = ['method' => 'GET', 'path' => $path, 'controller' => $controller, 'action' => $method];
    }

    public function post(string $path, string $controller, string $method): void
    {
        $this->routes[] = ['method' => 'POST', 'path' => $path, 'controller' => $controller, 'action' => $method];
    }

    public function dispatch(): void
    {
        $url    = $this->request->getUrl();
        $method = $this->request->getMethod();

        $base = parse_url(BASE_URL, PHP_URL_PATH);
        if ($base && str_starts_with($url, $base)) {
            $url = substr($url, strlen($base));
        }
        $url = '/' . ltrim($url, '/');

        foreach ($this->routes as $route) {
            $pattern = '#^' . preg_replace('/:([a-zA-Z0-9_]+)/', '(?P<$1>[^/]+)', $route['path']) . '$#';

            if ($route['method'] === $method && preg_match($pattern, $url, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                $file = ROOT . '/app/Controllers/' . $route['controller'] . '.php';
                if (!file_exists($file)) { $this->notFound(); return; }

                require_once $file;
                $ctrl = new $route['controller']();
                $ctrl->{$route['action']}(...array_values($params));
                return;
            }
        }

        $this->notFound();
    }

    public function notFound(): void
    {
        http_response_code(404);
        View::simple('errors.404');
    }

    public function redirect(string $url): void
    {
        Response::redirect($url);
    }

    public function __toString(): string
    {
        return "Router : " . count($this->routes) . " routes";
    }
}
