<?php

namespace App\Core;

/**
 * Router with named parameters, middleware and groups.
 *
 *   $router->get('/admin/teachers/{id}', [TeacherController::class, 'show'], ['auth', 'role:admin']);
 */
class Router
{
    protected array $routes = [];
    protected array $groupStack = [];

    public function get(string $uri, array|callable $action, array $middleware = []): void
    {
        $this->add('GET', $uri, $action, $middleware);
    }

    public function post(string $uri, array|callable $action, array $middleware = []): void
    {
        $this->add('POST', $uri, $action, $middleware);
    }

    public function put(string $uri, array|callable $action, array $middleware = []): void
    {
        $this->add('PUT', $uri, $action, $middleware);
    }

    public function delete(string $uri, array|callable $action, array $middleware = []): void
    {
        $this->add('DELETE', $uri, $action, $middleware);
    }

    /**
     * Group routes under a common prefix and/or shared middleware.
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    protected function add(string $method, string $uri, array|callable $action, array $middleware): void
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'] ?? '';
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware'] ?? []);
        }

        $uri = '/' . trim($prefix . $uri, '/');
        $uri = $uri === '/' ? '/' : rtrim($uri, '/');

        $this->routes[] = [
            'method'     => $method,
            'uri'        => $uri,
            'action'     => $action,
            'middleware' => array_merge($groupMiddleware, $middleware),
            'pattern'    => $this->compile($uri),
        ];
    }

    protected function compile(string $uri): string
    {
        $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $uri);
        return '#^' . $pattern . '$#';
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $uri    = $request->uri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    Middleware::run($mw, $request);
                }

                $this->runAction($route['action'], array_values($params), $request);
                return;
            }
        }

        Response::abort(404, 'Sahifa topilmadi: ' . $uri);
    }

    protected function runAction(array|callable $action, array $params, Request $request): void
    {
        if (is_callable($action)) {
            call_user_func_array($action, $params);
            return;
        }

        [$class, $method] = $action;
        if (!class_exists($class)) {
            Response::abort(500, "Controller topilmadi: {$class}");
        }
        $controller = new $class();
        if (!method_exists($controller, $method)) {
            Response::abort(500, "Metod topilmadi: {$class}@{$method}");
        }
        call_user_func_array([$controller, $method], $params);
    }
}
