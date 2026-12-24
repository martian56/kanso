<?php

declare(strict_types=1);

namespace Kanso\Auth;

use Kanso\Core\Session;
use Kanso\Domain\User;
use Kanso\Domain\Workspace;
use Kanso\Repository\RoleRepository;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;

final class Auth
{
    private const USER_KEY = 'user_id';
    private const WORKSPACE_KEY = 'workspace_id';
    private const PASSWORD_KEY = 'password_fingerprint';

    private ?User $user = null;
    private bool $resolved = false;
    private ?Workspace $workspace = null;
    private bool $workspaceResolved = false;
    private ?array $workspaces = null;
    private ?array $permissions = null;

    public function __construct(
        private readonly Session $session,
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
        private readonly WorkspaceRepository $workspaceRepository
    ) {
    }

    public function user(): ?User
    {
        if (!$this->resolved) {
            $this->resolved = true;
            $id = $this->session->get(self::USER_KEY);
            $user = is_int($id) ? $this->users->find($id) : null;

            if ($user !== null && !$user->isActive) {
                $this->session->invalidate();
                $user = null;
            }

            if ($user !== null) {
                $fingerprint = $this->session->get(self::PASSWORD_KEY);

                if ($fingerprint === null) {
                    $this->session->set(self::PASSWORD_KEY, self::fingerprint($user));
                } elseif (!hash_equals($fingerprint, self::fingerprint($user))) {
                    $this->session->invalidate();
                    $user = null;
                }
            }

            $this->user = $user;
        }

        return $this->user;
    }

    public function passwordChanged(): void
    {
        $user = $this->user() !== null ? $this->users->find($this->user->id) : null;

        if ($user !== null) {
            $this->user = $user;
            $this->session->set(self::PASSWORD_KEY, self::fingerprint($user));
        }
    }

    private static function fingerprint(User $user): string
    {
        return hash('sha256', $user->passwordHash);
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function isSuperadmin(): bool
    {
        return $this->user()?->isSuperadmin ?? false;
    }

    public function attempt(string $email, string $password): ?User
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            password_verify($password, '$2y$12$YsbphSd.7RnLOlhNbK8ObuKO9clDzmZ28dsmURFKUDEh5ysWRVImW');

            return null;
        }

        if (!password_verify($password, $user->passwordHash)) {
            return null;
        }

        $this->users->rehashIfNeeded($user, $password);

        return $user;
    }

    public function login(User $user): void
    {
        $this->session->regenerate();
        $user = $this->users->find($user->id) ?? $user;
        $this->session->set(self::USER_KEY, $user->id);
        $this->session->set(self::PASSWORD_KEY, self::fingerprint($user));
        $this->session->forget(self::WORKSPACE_KEY);
        $this->users->touchLogin($user->id);
        $this->user = $user;
        $this->resolved = true;
        $this->resetWorkspace();
    }

    public function logout(): void
    {
        $this->session->invalidate();
        $this->user = null;
        $this->resetWorkspace();
    }

    public function workspaces(): array
    {
        $user = $this->user();

        if ($user === null) {
            return [];
        }

        return $this->workspaces ??= $this->workspaceRepository->forUser($user->id);
    }

    public function workspace(): ?Workspace
    {
        if ($this->workspaceResolved) {
            return $this->workspace;
        }

        $this->workspaceResolved = true;
        $user = $this->user();

        if ($user === null) {
            return null;
        }

        $candidates = array_filter([$this->session->get(self::WORKSPACE_KEY), $user->lastWorkspaceId], 'is_int');

        foreach ($candidates as $workspaceId) {
            $membership = $this->workspaceRepository->membership($user->id, $workspaceId);

            if ($membership !== null) {
                return $this->workspace = $this->remember($membership);
            }
        }

        $first = $this->workspaces()[0] ?? null;

        return $this->workspace = $first !== null ? $this->remember($first) : null;
    }

    public function switchTo(int $workspaceId): ?Workspace
    {
        $user = $this->user();
        $membership = $user !== null ? $this->workspaceRepository->membership($user->id, $workspaceId) : null;

        if ($membership === null) {
            return null;
        }

        $this->resetWorkspace();
        $this->workspaceResolved = true;

        return $this->workspace = $this->remember($membership);
    }

    public function forgetWorkspaces(): void
    {
        $this->session->forget(self::WORKSPACE_KEY);
        $this->resetWorkspace();
    }

    public function can(string $permission): bool
    {
        $workspace = $this->workspace();

        if ($workspace === null || $workspace->role === null) {
            return false;
        }

        $this->permissions ??= array_flip($this->roles->permissionSlugs($workspace->role->id));

        return isset($this->permissions[$permission]);
    }

    private function remember(Workspace $workspace): Workspace
    {
        $user = $this->user();
        $this->session->set(self::WORKSPACE_KEY, $workspace->id);

        if ($user !== null && $user->lastWorkspaceId !== $workspace->id) {
            $this->users->rememberWorkspace($user->id, $workspace->id);
        }

        $this->permissions = null;

        return $workspace;
    }

    private function resetWorkspace(): void
    {
        $this->workspace = null;
        $this->workspaceResolved = false;
        $this->workspaces = null;
        $this->permissions = null;
    }
}
