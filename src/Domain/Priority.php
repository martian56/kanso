<?php

declare(strict_types=1);

namespace Kanso\Domain;

final class Priority
{
    public const NONE = 0;
    public const URGENT = 1;
    public const HIGH = 2;
    public const MEDIUM = 3;
    public const LOW = 4;

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly int $position
    ) {
    }

    public static function fromRow(array $row, string $prefix = ''): self
    {
        return new self((int) $row[$prefix . 'id'], $row[$prefix . 'name'], (int) $row[$prefix . 'position']);
    }

    public function isNone(): bool
    {
        return $this->id === self::NONE;
    }

    public function icon(): string
    {
        return match ($this->id) {
            self::URGENT => 'priority-urgent',
            self::HIGH => 'priority-high',
            self::MEDIUM => 'priority-medium',
            self::LOW => 'priority-low',
            default => 'priority-none',
        };
    }
}
