<?php

declare(strict_types=1);

namespace Kanso\Http;

final class Request
{
    private array $routeParams = [];

    public function __construct(
        private readonly string $method,
        private readonly string $route,
        private readonly array $query,
        private readonly array $body,
        private readonly array $server
    ) {
    }

    public static function capture(): self
    {
        $route = is_string($_GET['r'] ?? null) ? trim($_GET['r'], '/') : '';

        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $route, $_GET, $_POST, $_SERVER);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function route(): string
    {
        return $this->route;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function queryArray(string $key): array
    {
        $value = $this->query[$key] ?? [];

        if (is_scalar($value)) {
            $value = $value === '' ? [] : explode(',', (string) $value);
        }

        return array_values(array_filter(array_map(static fn ($item) => is_scalar($item) ? trim((string) $item) : '', $value), static fn ($item) => $item !== ''));
    }

    public function allQuery(): array
    {
        $query = $this->query;
        unset($query['r']);

        return $query;
    }

    public function input(string $key, ?string $default = null): ?string
    {
        $value = $this->body[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function raw(string $key): string
    {
        $value = $this->body[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    public function inputArray(string $key): array
    {
        $value = $this->body[$key] ?? [];

        return is_array($value) ? array_values(array_filter($value, 'is_scalar')) : [];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body);
    }

    public function all(): array
    {
        return $this->body;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public function wantsJson(): bool
    {
        return str_contains((string) $this->header('Accept'), 'application/json')
            || $this->header('X-Requested-With') === 'fetch';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isSecure(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public function referer(): ?string
    {
        return $this->header('Referer');
    }

    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function param(string $key): string
    {
        return (string) ($this->routeParams[$key] ?? '');
    }
}
