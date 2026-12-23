<?php

declare(strict_types=1);

namespace Kanso\Service;

use Kanso\Core\Config;
use Kanso\Core\Database;
use Kanso\Core\View;
use Kanso\Domain\Invitation;
use Kanso\Domain\Role;
use Kanso\Domain\User;
use Kanso\Domain\Workspace;
use Kanso\Mail\Mailer;
use Kanso\Mail\Message;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;
use Kanso\Support\ValidationException;
use Throwable;

final class InvitationService
{
    private const LIFETIME_DAYS = 7;

    private const SELECT = 'SELECT inv.*, w.name AS workspace_name, r.slug AS role_slug, r.name AS role_name, r.description AS role_description,
            u.name AS inviter_name
        FROM workspace_invitations inv
        JOIN workspaces w ON w.id = inv.workspace_id
        JOIN roles r ON r.id = inv.role_id
        LEFT JOIN users u ON u.id = inv.invited_by';

    public function __construct(
        private readonly Database $db,
        private readonly WorkspaceRepository $workspaces,
        private readonly UserRepository $users,
        private readonly Mailer $mailer,
        private readonly View $view,
        private readonly Config $config
    ) {
    }

    public function invite(Workspace $workspace, User $inviter, string $email, Role $role): array
    {
        $email = mb_strtolower(trim($email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessage('email', 'Enter a valid email address.');
        }

        $existing = $this->users->findByEmail($email);

        if ($existing !== null && $this->workspaces->isMember($workspace->id, $existing->id)) {
            throw ValidationException::withMessage('email', "{$existing->name} is already a member of this workspace.");
        }

        if ($existing !== null) {
            $this->workspaces->addMember($workspace->id, $existing->id, $role->id);
            $this->notify($existing->email, $existing->name, $workspace, $inviter, $role, url('dashboard'), 'emails/added-to-workspace');

            return ['status' => 'added', 'name' => $existing->name, 'link' => null];
        }

        $token = bin2hex(random_bytes(32));

        $this->db->transaction(function (Database $db) use ($workspace, $inviter, $email, $role, $token): void {
            $db->execute('DELETE FROM workspace_invitations WHERE workspace_id = ? AND email = ? AND accepted_at IS NULL', [$workspace->id, $email]);
            $db->insert(
                'INSERT INTO workspace_invitations (workspace_id, email, role_id, token_hash, invited_by, expires_at)
                 VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . self::LIFETIME_DAYS . ' DAY))',
                [$workspace->id, $email, $role->id, hash('sha256', $token), $inviter->id]
            );
        });

        $link = $this->absolute(url('invite', ['token' => $token]));
        $this->notify($email, '', $workspace, $inviter, $role, $link, 'emails/invitation');

        return ['status' => 'invited', 'name' => $email, 'link' => $link];
    }

    public function pending(int $workspaceId): array
    {
        return array_map(
            static fn (array $row) => Invitation::fromRow($row),
            $this->db->select(self::SELECT . ' WHERE inv.workspace_id = ? AND inv.accepted_at IS NULL ORDER BY inv.created_at DESC', [$workspaceId])
        );
    }

    public function revoke(int $workspaceId, int $invitationId): void
    {
        $this->db->execute('DELETE FROM workspace_invitations WHERE id = ? AND workspace_id = ? AND accepted_at IS NULL', [$invitationId, $workspaceId]);
    }

    public function findByToken(string $token): ?Invitation
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $row = $this->db->first(
            self::SELECT . ' WHERE inv.token_hash = ? AND inv.accepted_at IS NULL AND inv.expires_at > NOW()',
            [hash('sha256', $token)]
        );

        return $row ? Invitation::fromRow($row) : null;
    }

    public function accept(string $token, User $user): ?Invitation
    {
        $invitation = $this->findByToken($token);

        if ($invitation === null || strcasecmp($invitation->email, $user->email) !== 0) {
            return null;
        }

        $this->db->transaction(function (Database $db) use ($invitation, $user): void {
            $this->workspaces->addMember($invitation->workspaceId, $user->id, $invitation->role->id);
            $db->execute('UPDATE workspace_invitations SET accepted_at = NOW() WHERE id = ?', [$invitation->id]);
        });

        return $invitation;
    }

    private function notify(string $email, string $name, Workspace $workspace, User $inviter, Role $role, string $link, string $template): void
    {
        $data = [
            'workspace' => $workspace,
            'inviter' => $inviter,
            'role' => $role,
            'link' => $this->absolute($link),
            'days' => self::LIFETIME_DAYS,
        ];

        try {
            $this->mailer->send(new Message(
                $email,
                $name,
                "{$inviter->name} invited you to {$workspace->name} on Kanso",
                $this->view->render($template, $data, null),
                $this->view->render($template . '-text', $data, null)
            ));
        } catch (Throwable $exception) {
            error_log('Invitation email failed: ' . $exception->getMessage());
        }
    }

    private function absolute(string $path): string
    {
        return str_starts_with($path, 'http') ? $path : rtrim($this->config->get('APP_URL', ''), '/') . $path;
    }
}
