<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Member;
use Kanso\Http\HttpException;
use Kanso\Http\Response;
use Kanso\Support\ValidationException;

final class MemberController extends Controller
{
    public function index(): Response
    {
        $workspaceId = $this->workspaceId();

        return $this->view('workspaces/members', [
            'title' => 'Members',
            'members' => $this->app->workspaces()->members($workspaceId),
            'invitations' => can('members.manage') ? $this->app->invitations()->pending($workspaceId) : [],
            'roles' => $this->app->roles()->all(),
            'inviteLink' => $this->app->session()->get('last_invite_link'),
        ]);
    }

    public function invite(): Response
    {
        $this->app->session()->forget('last_invite_link');
        $role = $this->app->roles()->find((int) $this->request->input('role_id'))
            ?? throw HttpException::notFound('This role does not exist.');

        try {
            $result = $this->app->invitations()->invite($this->currentWorkspace(), $this->user(), (string) $this->request->input('email', ''), $role);
        } catch (ValidationException $exception) {
            return $this->invalid($exception->errors(), $this->redirect('members'));
        }

        if ($result['status'] === 'added') {
            return $this->success("{$result['name']} was added as {$role->name}", $this->redirect('members'));
        }

        $this->app->session()->set('last_invite_link', $result['link']);

        return $this->success("Invitation sent to {$result['name']}", $this->redirect('members'));
    }

    public function changeRole(): Response
    {
        $member = $this->findMember();
        $role = $this->app->roles()->find((int) $this->request->input('role_id'))
            ?? throw HttpException::notFound('This role does not exist.');
        $workspaceId = $this->workspaceId();

        if ($member->role->isAdmin() && !$role->isAdmin() && $this->app->workspaces()->countAdmins($workspaceId) <= 1) {
            return $this->invalid(['role_id' => 'A workspace needs at least one admin.'], $this->redirect('members'));
        }

        $this->app->workspaces()->setMemberRole($workspaceId, $member->user->id, $role->id);

        return $this->success("{$member->user->name} is now {$role->name}", $this->redirect('members'));
    }

    public function remove(): Response
    {
        $member = $this->findMember();
        $workspaceId = $this->workspaceId();

        if ($member->user->id === $this->user()->id) {
            return $this->invalid(['member' => 'Use “Leave workspace” to remove yourself.'], $this->redirect('members'));
        }

        if ($member->role->isAdmin() && $this->app->workspaces()->countAdmins($workspaceId) <= 1) {
            return $this->invalid(['member' => 'A workspace needs at least one admin.'], $this->redirect('members'));
        }

        $this->app->workspaces()->removeMember($workspaceId, $member->user->id);

        return $this->success("{$member->user->name} was removed from the workspace", $this->redirect('members'));
    }

    public function revokeInvitation(): Response
    {
        $this->app->invitations()->revoke($this->workspaceId(), (int) $this->request->param('invitation'));

        return $this->success('Invitation revoked', $this->redirect('members'));
    }

    private function findMember(): Member
    {
        $userId = (int) $this->request->param('user');

        foreach ($this->app->workspaces()->members($this->workspaceId()) as $member) {
            if ($member->user->id === $userId) {
                return $member;
            }
        }

        throw HttpException::notFound('This person is not a member of the workspace.');
    }
}
