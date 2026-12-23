<?php

declare(strict_types=1);

namespace Kanso\Service;

use Kanso\Core\Database;
use Kanso\Domain\Role;
use Kanso\Repository\LabelRepository;
use Kanso\Repository\RoleRepository;
use Kanso\Repository\WorkspaceRepository;

final class WorkspaceService
{
    public const DEFAULT_LABELS = [
        'Bug' => '#eb5757',
        'Feature' => '#bb87fc',
        'Improvement' => '#4ea7fc',
        'Research' => '#26b5ce',
        'Errand' => '#f2c94c',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly WorkspaceRepository $workspaces,
        private readonly LabelRepository $labels,
        private readonly RoleRepository $roles
    ) {
    }

    public function create(string $name, int $ownerId): int
    {
        return $this->db->transaction(function () use ($name, $ownerId): int {
            $adminRole = $this->roles->findBySlug(Role::ADMIN);
            $workspaceId = $this->workspaces->create($name, $ownerId, $adminRole->id);

            foreach (self::DEFAULT_LABELS as $labelName => $color) {
                $this->labels->create($workspaceId, $labelName, $color);
            }

            return $workspaceId;
        });
    }
}
