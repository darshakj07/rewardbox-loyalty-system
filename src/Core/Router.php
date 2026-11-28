<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Router
 * Clean, lightweight HTTP request router.
 */
class Router
{
    private array $routes = [];

    /**
     * Register a GET route.
     */
    public function get(string $path, callable|array $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register a POST route.
     */
    public function post(string $path, callable|array $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Add a route definition.
     */
    public function addRoute(string $method, string $path, callable|array $handler): self
    {
        $normalizedPath = '/' . trim($path, '/');
        $this->routes[strtoupper($method)][$normalizedPath] = $handler;
        return $this;
    }

    /**
     * Dispatch the current request to the matched handler.
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $path   = $request->getPath();

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            return $this->handleNotFound($request);
        }

        try {
            $result = null;

            if (is_callable($handler)) {
                $result = call_user_func($handler, $request);
            } elseif (is_array($handler) && count($handler) === 2) {
                [$class, $action] = $handler;
                $controller = new $class();
                $result = call_user_func([$controller, $action], $request);
            }

            if ($result instanceof Response) {
                return $result;
            }

            if (is_array($result)) {
                return Response::json($result);
            }

            return Response::html((string)$result);
        } catch (\Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Render a clean 404 response.
     */
    private function handleNotFound(Request $request): Response
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            return Response::json([
                'success' => false,
                'error'   => 'Route not found: ' . $request->getPath(),
            ], 404);
        }

        $html = '<!DOCTYPE html><html><head><title>404 - Not Found</title>'
              . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
              . '</head><body class="bg-light d-flex align-items-center min-vh-100">'
              . '<div class="container text-center py-5">'
              . '<h1 class="display-1 fw-bold text-secondary">404</h1>'
              . '<h3 class="mb-3">Page Not Found</h3>'
              . '<p class="text-muted">The requested path <code>' . e($request->getPath()) . '</code> does not exist.</p>'
              . '<a href="' . url('/') . '" class="btn btn-primary mt-3">Back to RewardBox</a>'
              . '</div></body></html>';

        return Response::html($html, 404);
    }

    /**
     * Handle internal uncaught exceptions safely.
     */
    private function handleException(\Throwable $e): Response
    {
        $debug = (bool)Config::get('app.debug', false);

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            return Response::json([
                'success' => false,
                'error'   => $debug ? $e->getMessage() : 'An internal server error occurred.',
                'trace'   => $debug ? explode("\n", $e->getTraceAsString()) : null,
            ], 500);
        }

        $detail = $debug
            ? '<pre class="bg-light p-3 border rounded text-start text-danger mt-3"><code>'
                . e($e->getMessage()) . "\n\n" . e($e->getTraceAsString()) . '</code></pre>'
            : '<p class="text-muted">An internal error occurred. Please check system logs.</p>';

        $html = '<!DOCTYPE html><html><head><title>500 - Server Error</title>'
              . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
              . '</head><body class="bg-light d-flex align-items-center min-vh-100">'
              . '<div class="container text-center py-5">'
              . '<h1 class="display-1 fw-bold text-danger">500</h1>'
              . '<h3 class="mb-3">Internal Server Error</h3>'
              . $detail
              . '<a href="' . url('/') . '" class="btn btn-secondary mt-3">Home</a>'
              . '</div></body></html>';

        return Response::html($html, 500);
    }
}
