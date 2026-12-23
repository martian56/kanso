<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Project;
use Kanso\Http\HttpException;
use Kanso\Http\Response;

final class ProjectController extends Controller
{
    public function index(): Response
    {
        return $this->view('projects/index', [
            'title' => 'Projects',
            'projects' => $this->app->projects()->forWorkspace($this->workspaceId()),
        ]);
    }

    public function create(): Response
    {
        return $this->view('projects/form', [
            'title' => 'New project',
            'project' => null,
            'onboarding' => $this->app->projects()->forWorkspace($this->workspaceId()) === [],
        ]);
    }

    public function store(): Response
    {
        [$data, $errors] = $this->validated(0);

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('projects/new'));
        }

        $this->app->projects()->create($this->workspaceId(), $data['name'], $data['identifier'], $data['color'], $data['description']);

        return $this->success("Project {$data['name']} created", $this->redirect('project/' . $data['identifier']));
    }

    public function edit(): Response
    {
        $project = $this->findProject();

        return $this->view('projects/form', ['title' => 'Edit ' . $project->name, 'project' => $project, 'onboarding' => false]);
    }

    public function update(): Response
    {
        $project = $this->findProject();
        [$data, $errors] = $this->validated($project->id);

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('project/' . $project->identifier . '/edit'));
        }

        $this->app->projects()->update($this->workspaceId(), $project->id, $data['name'], $data['identifier'], $data['color'], $data['description']);

        return $this->success('Project updated', $this->redirect('projects'));
    }

    public function destroy(): Response
    {
        $project = $this->findProject();

        if ($this->request->input('confirm') !== $project->identifier) {
            return $this->invalid(['confirm' => "Type {$project->identifier} to confirm that you want to delete this project."], $this->redirect('project/' . $project->identifier . '/edit'));
        }

        $this->app->projects()->delete($this->workspaceId(), $project->id);

        return $this->success("Project {$project->name} and its issues were deleted", $this->redirect('projects'));
    }

    private function validated(int $projectId): array
    {
        $name = (string) $this->request->input('name', '');
        $identifier = strtoupper((string) $this->request->input('identifier', ''));
        $color = (string) $this->request->input('color', Project::COLORS[0]);
        $description = (string) $this->request->input('description', '');
        $errors = [];

        if ($identifier === '' && $name !== '') {
            $identifier = Project::suggestIdentifier($name);
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['name'] = 'The project name must be between 2 and 60 characters.';
        } elseif ($this->app->projects()->nameTaken($this->workspaceId(), $name, $projectId)) {
            $errors['name'] = 'You already have a project with this name.';
        }

        if (!preg_match('/^[A-Z][A-Z0-9]{1,4}$/', $identifier)) {
            $errors['identifier'] = 'The identifier must be 2 to 5 letters or digits and start with a letter, like KAN.';
        } elseif ($this->app->projects()->identifierTaken($this->workspaceId(), $identifier, $projectId)) {
            $errors['identifier'] = "The identifier {$identifier} is already used by another project.";
        }

        if (!in_array($color, Project::COLORS, true)) {
            $color = Project::COLORS[0];
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = 'Keep the description under 255 characters.';
        }

        return [[
            'name' => $name,
            'identifier' => $identifier,
            'color' => $color,
            'description' => $description === '' ? null : $description,
        ], $errors];
    }

    private function findProject(): Project
    {
        return $this->app->projects()->findByIdentifier($this->workspaceId(), $this->request->param('project'))
            ?? throw HttpException::notFound('This project does not exist.');
    }
}
