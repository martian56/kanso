<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Status;

final class StatusRepository
{
    private ?array $cache = null;

    public function __construct(private readonly Database $db)
    {
    }

    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = [];

            foreach ($this->db->select('SELECT * FROM statuses ORDER BY position') as $row) {
                $status = Status::fromRow($row);
                $this->cache[$status->id] = $status;
            }
        }

        return $this->cache;
    }

    public function find(int $id): ?Status
    {
        return $this->all()[$id] ?? null;
    }

    public function defaultForNewIssue(): Status
    {
        foreach ($this->all() as $status) {
            if ($status->category === Status::UNSTARTED) {
                return $status;
            }
        }

        return reset($this->cache);
    }
}
