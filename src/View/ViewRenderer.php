<?php

declare(strict_types=1);

namespace App\View;

use RuntimeException;

class ViewRenderer
{
    public function __construct(
        private readonly string $templatesPath
    ) {}

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], string $layout = 'layouts/main'): string
    {
        $templateFile = $this->templatesPath . '/' . $template . '.php';
        if (!file_exists($templateFile)) {
            throw new RuntimeException("Szablon nie istnieje: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string) ob_get_clean();

        $layoutFile = $this->templatesPath . '/' . $layout . '.php';
        if (!file_exists($layoutFile)) {
            throw new RuntimeException("Layout nie istnieje: {$layout}");
        }

        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }
}