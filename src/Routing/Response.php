<?php

declare(strict_types=1);

namespace App\Routing;

class Response
{
    public function __construct(
        private string $content = '',
        private int $statusCode = 200,
        private array $headers = []
    ) {}

    public static function json(array $data, int $statusCode = 200): self
    {
        return new self(
            content: json_encode($data, JSON_THROW_ON_ERROR),
            statusCode: $statusCode,
            headers: ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function html(string $html, int $statusCode = 200): self
    {
        return new self(
            content: $html,
            statusCode: $statusCode,
            headers: ['Content-Type' => 'text/html; charset=utf-8']
        );
    }

    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self(
            content: '',
            statusCode: $statusCode,
            headers: ['Location' => $url]
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $header => $value) {
            header("{$header}: {$value}");
        }
        echo $this->content;
    }
}