<?php

namespace Core\Router;

use Core\Http\Request;
use Core\Http\Response;

class Router
{
    private array $routes = [];
    private Request $request;
    private Response $response;

    public function __construct(Request $request, Response $response)
    {
        $this->request  = $request;
        $this->response = $response;
    }

    // ── Registration ─────────────────────────────────────────────────────────

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $this->routes[] = [
            'method'     => $method,
            'path'       => $path,
            'pattern'    => $this->buildPattern($path),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    // ── Dispatch ─────────────────────────────────────────────────────────────

    public function dispatch(): void
    {
        $method = $this->request->method();
        $uri    = $this->request->uri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract named params
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->request->setParams($params);

                // Run middleware chain — entry can be a class string or [class, ...args]
                foreach ($route['middleware'] as $mw) {
                    if (is_array($mw)) {
                        $class = $mw[0];
                        $args  = array_slice($mw, 1);
                        $instance = new $class($this->request, $this->response, ...$args);
                    } else {
                        $instance = new $mw($this->request, $this->response);
                    }
                    if (!$instance->handle()) {
                        return;
                    }
                }

                // Call handler
                $this->callHandler($route['handler']);
                return;
            }
        }

        // 404
        $this->response->setStatus(404);
        $this->callView('errors/404');
    }

    private function callHandler(array|callable $handler): void
    {
        if (is_callable($handler)) {
            call_user_func($handler, $this->request, $this->response);
            return;
        }

        [$class, $method] = $handler;
        $controller = new $class($this->request, $this->response);
        $controller->$method();
    }

    private function callView(string $view): void
    {
        $file = VIEW_PATH . '/' . $view . '.php';
        if (file_exists($file)) {
            include $file;
        } else {
            echo '<h1>404 — Page Not Found</h1>';
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buildPattern(string $path): string
    {
        // Convert {param} to named capture groups
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
}
