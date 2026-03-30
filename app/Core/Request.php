<?php

/**
 * Encapsule les données de la requête HTTP entrante.
 */
class Request
{
    private string $method;
    private string $url;
    private array  $body;
    private array  $params;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->url    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->body   = $_POST;
        $this->params = $_GET;
    }

    public function getMethod(): string { return strtoupper($this->method); }
    public function getUrl(): string    { return $this->url; }
    public function getBody(): array    { return $this->body; }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function isPost(): bool { return $this->method === 'POST'; }
    public function isGet(): bool  { return $this->method === 'GET'; }

    public function __toString(): string
    {
        return "{$this->method} {$this->url}";
    }
}
