<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Response
 * Encapsulates the HTTP response and provides helper methods for JSON and redirects.
 */
class Response
{
    private int $statusCode;
    private array $headers;
    private string $content;

    public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
    {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Send headers and output content to client.
     */
    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        echo $this->content;
    }

    /**
     * Factory: return a JSON response.
     */
    public static function json(mixed $data, int $statusCode = 200): self
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        return new self($json ?: '{}', $statusCode, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }

    /**
     * Factory: return a redirect response.
     */
    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self('', $statusCode, [
            'Location' => $url,
        ]);
    }

    /**
     * Factory: return an HTML response.
     */
    public static function html(string $html, int $statusCode = 200): self
    {
        return new self($html, $statusCode, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }
}
