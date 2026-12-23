<?php

declare(strict_types=1);

namespace Kanso\Core;

use RuntimeException;

final class Config
{
    private function __construct(private readonly array $values)
    {
    }

    public static function fromEnvFile(string $path): self
    {
        if (!is_readable($path)) {
            throw new RuntimeException("Configuration file not found: {$path}");
        }

        $values = [];

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $values[$key] = self::unquote($value);
        }

        return new self($values);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $value = $this->values[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function require(string $key): string
    {
        $value = $this->get($key);

        if ($value === null) {
            throw new RuntimeException("Missing configuration value: {$key}");
        }

        return $value;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return $value === null ? $default : (int) $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    private static function unquote(string $value): string
    {
        $length = strlen($value);

        if ($length >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$length - 1] === $value[0]) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}
