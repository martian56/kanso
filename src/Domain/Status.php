<?php

declare(strict_types=1);

namespace Kanso\Domain;

final class Status
{
    public const BACKLOG = 'backlog';
    public const UNSTARTED = 'unstarted';
    public const STARTED = 'started';
    public const COMPLETED = 'completed';
    public const CANCELED = 'canceled';

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $category,
        public readonly string $color,
        public readonly int $position
    ) {
    }

    public static function fromRow(array $row, string $prefix = ''): self
    {
        return new self(
            (int) $row[$prefix . 'id'],
            $row[$prefix . 'name'],
            $row[$prefix . 'category'],
            $row[$prefix . 'color'],
            (int) $row[$prefix . 'position']
        );
    }

    public function isCompleted(): bool
    {
        return $this->category === self::COMPLETED;
    }

    public function isClosed(): bool
    {
        return $this->category === self::COMPLETED || $this->category === self::CANCELED;
    }

    public function icon(): string
    {
        return match ($this->category) {
            self::BACKLOG => 'status-backlog',
            self::UNSTARTED => 'status-todo',
            self::STARTED => $this->name === 'In Review' ? 'status-review' : 'status-progress',
            self::COMPLETED => 'status-done',
            default => 'status-canceled',
        };
    }
}
