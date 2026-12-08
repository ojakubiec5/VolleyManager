<?php

declare(strict_types=1);

namespace App\Routing;

class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $queryParams,
        private readonly array $bodyParams,
        private readonly array $files
    ) {}

    public static function createFromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        return new self(
            method: strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            path: rtrim($path, '/') === '' ? '/' : rtrim($path, '/'),
            queryParams: $_GET,
            bodyParams: $_POST,
            files: $_FILES
        );
    }

    public function getMethod(): string { return $this->method; }
    public function getPath(): string { return $this->path; }
    public function getQueryParam(string $key, mixed $default = null): mixed { return $this->queryParams[$key] ?? $default; }
    public function getBodyParam(string $key, mixed $default = null): mixed { return $this->bodyParams[$key] ?? $default; }
    public function getFiles(): array { return $this->files; }
}