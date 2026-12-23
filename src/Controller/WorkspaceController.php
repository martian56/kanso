<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\HttpException;
use Kanso\Http\Response;

final class WorkspaceController extends Controller
{
    public function create(): Response
    {
        $hasWorkspace = $this->app->auth()->workspace() !== null;

        if (!$hasWorkspace) {
            return $this->view('workspaces/create', ['title' => 'Create a workspace', 'standalone' => true], 'layouts/auth');
        }

        return $this->view('workspaces/create', ['title' => 'Create a workspace', 'standalone' => false]);
    }

    public function store(): Response
    {
        $name = (string) $this->request->input('name', '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            return $this->invalid(['name' => 'The workspace name must be between 2 and 60 characters.'], $this->redirect('workspaces/new'));
        }

        $workspaceId = $this->app->workspaceService()->create($name, $this->user()->id);
        $this->app->auth()->switchTo($workspaceId);

        return $this->success("Workspace {$name} created", $this->redirect('projects/new'));
    }

    public function switch(): Response
    {
        $workspace = $this->app->auth()->switchTo((int) $this->request->input('workspace_id'));

        if ($workspace === null) {
            throw HttpException::forbidden('You are not a member of this workspace.');
        }

        return $this->success("Switched to {$workspace->name}", $this->redirect('dashboard'));
    }

    public function settings(): Response
    {
        return $this->view('workspaces/settings', ['title' => 'Workspace settings']);
    }

    public function update(): Response
    {
        $name = (string) $this->request->input('name', '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            return $this->invalid(['name' => 'The workspace name must be between 2 and 60 characters.'], $this->redirect('workspace/settings'));
        }

        $this->app->workspaces()->rename($this->workspaceId(), $name);

        return $this->success('Workspace renamed', $this->redirect('workspace/settings'));
    }

    public function destroy(): Response
    {
        $workspace = $this->currentWorkspace();

        if ($this->request->input('confirm') !== $workspace->name) {
            return $this->invalid(['confirm' => "Type {$workspace->name} to confirm."], $this->redirect('workspace/settings'));
        }

        $this->app->workspaces()->delete($workspace->id);
        $this->app->auth()->forgetWorkspaces();

        return $this->success("Workspace {$workspace->name} was deleted", $this->redirect('dashboard'));
    }

    public function leave(): Response
    {
        $workspace = $this->currentWorkspace();
        $user = $this->user();

        if ($workspace->role?->isAdmin() && $this->app->workspaces()->countAdmins($workspace->id) <= 1) {
            return $this->invalid(['workspace' => 'You are the only admin. Make someone else an admin, or delete the workspace.'], $this->redirect('members'));
        }

        $this->app->workspaces()->removeMember($workspace->id, $user->id);
        $this->app->auth()->forgetWorkspaces();

        return $this->success("You left {$workspace->name}", $this->redirect('dashboard'));
    }
}
