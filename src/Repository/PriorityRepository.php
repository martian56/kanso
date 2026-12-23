<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Priority;

final class PriorityRepository
{
    private ?array $cache = null;

    public function __construct(private readonly Database $db)
    {
    }

    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = [];

            foreach ($this->db->select('SELECT * FROM priorities ORDER BY position') as $row) {
                $priority = Priority::fromRow($row);
                $this->cache[$priority->id] = $priority;
            }
        }

        return $this->cache;
    }

    public function find(int $id): ?Priority
    {
        return $this->all()[$id] ?? null;
    }
}
