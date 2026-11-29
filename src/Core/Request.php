<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Request
 * Encapsulates the HTTP request, providing safe input access and URI normalization.
 */
class Request
{
    private string $method;
    private string $uri;
    private string $path;
    private array $get;
    private array $post;
    private array $server;

    public function __construct(
        array $get = [],
        array $post = [],
        array $server = []
    ) {
        $this->get    = $get ?: $_GET;
        $this->post   = $post ?: $_POST;
        $this->server = $server ?: $_SERVER;

        $this->method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        $this->uri    = $this->server['REQUEST_URI'] ?? '/';
        $this->path   = $this->normalizePath($this->uri);
    }

    /**
     * Normalize the request path by stripping subfolder prefixes (e.g. XAMPP subdirectories).
     */
    private function normalizePath(string $rawUri): string
    {
        $path = parse_url($rawUri, PHP_URL_PATH) ?: '/';

        // Normalize backslashes if any
        $scriptName = str_replace('\\', '/', $this->server['SCRIPT_NAME'] ?? '');
        $scriptDir  = str_replace('\\', '/', dirname($scriptName));

        // Strip exact script file (e.g. /rewardbox-loyalty-system/public/index.php)
        if (!empty($scriptName) && str_starts_with($path, $scriptName)) {
            $path = substr($path, strlen($scriptName));
        }
        // Or strip parent folder (e.g. /rewardbox-loyalty-system/public)
        elseif (!empty($scriptDir) && $scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir));
        }

        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /**
     * Retrieve a query parameter ($_GET).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->get[$key] ?? $default;
    }

    /**
     * Retrieve a body parameter ($_POST).
     */
    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * Retrieve a parameter from POST first, then GET.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->get[$key] ?? $default;
    }

    /**
     * Retrieve all input data (POST merged over GET).
     */
    public function all(): array
    {
        return array_merge($this->get, $this->post);
    }

    /**
     * Retrieve client IP address.
     */
    public function getIp(): string
    {
        $ip = $this->server['HTTP_X_FORWARDED_FOR'] ?? $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
        if (str_contains($ip, ',')) {
            $parts = explode(',', $ip);
            $ip = trim($parts[0]);
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    /**
     * Retrieve a request header.
     */
    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? $default;
    }
}
