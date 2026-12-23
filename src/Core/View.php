<?php

declare(strict_types=1);

namespace Kanso\Core;

use RuntimeException;

final class View
{
    private array $shared = [];

    public function __construct(private readonly string $directory)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = $this->renderFile($template, $data);

        if ($layout === null) {
            return $content;
        }

        return $this->renderFile($layout, $data + ['content' => $content]);
    }

    public function partial(string $template, array $data = []): string
    {
        unset($data['__path'], $data['__variables'], $data['content']);

        return $this->renderFile('partials/' . $template, $data);
    }

    private function renderFile(string $template, array $data): string
    {
        $path = $this->directory . '/' . $template . '.php';

        if (!is_file($path)) {
            throw new RuntimeException("View not found: {$template}");
        }

        $variables = $data + $this->shared;

        $render = function (string $__path, array $__variables): string {
            extract($__variables, EXTR_SKIP);
            ob_start();

            try {
                require $__path;
            } catch (\Throwable $exception) {
                ob_end_clean();

                throw $exception;
            }

            return (string) ob_get_clean();
        };

        return $render($path, $variables);
    }
}
