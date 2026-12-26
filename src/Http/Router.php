<?php

declare(strict_types=1);

namespace Kanso\Http;

final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    public function post(string $pattern, array $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    public function match(Request $request): ?array
    {
        $allowed = false;
        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->route(), $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowed = true;
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return $route + ['params' => $params];
        }

        if ($allowed) {
            throw new HttpException(405, 'This action is not available with this request method.');
        }

        return null;
    }

    private function add(string $method, string $pattern, array $handler, array $options): void
    {
        $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[A-Za-z0-9-]+)', trim($pattern, '/'));

        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'access' => $options['access'] ?? 'auth',
            'permission' => $options['can'] ?? null,
        ];
    }
}
