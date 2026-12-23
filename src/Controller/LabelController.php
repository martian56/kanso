<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Label;
use Kanso\Http\HttpException;
use Kanso\Http\Response;

final class LabelController extends Controller
{
    public function index(): Response
    {
        return $this->view('labels/index', [
            'title' => 'Labels',
            'labels' => $this->app->labels()->forWorkspace($this->workspaceId()),
            'editing' => (int) ($this->request->query('edit') ?? 0),
        ]);
    }

    public function store(): Response
    {
        [$name, $color, $errors] = $this->validated(0);

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('labels'));
        }

        $this->app->labels()->create($this->workspaceId(), $name, $color);

        return $this->success("Label {$name} created", $this->redirect('labels'));
    }

    public function update(): Response
    {
        $label = $this->findLabel();
        [$name, $color, $errors] = $this->validated($label->id);

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('labels', ['edit' => $label->id]));
        }

        $this->app->labels()->update($this->workspaceId(), $label->id, $name, $color);

        return $this->success('Label updated', $this->redirect('labels'));
    }

    public function destroy(): Response
    {
        $label = $this->findLabel();
        $this->app->labels()->delete($this->workspaceId(), $label->id);

        return $this->success("Label {$label->name} deleted", $this->redirect('labels'));
    }

    private function validated(int $labelId): array
    {
        $name = (string) $this->request->input('name', '');
        $color = (string) $this->request->input('color', '');
        $errors = [];

        if (mb_strlen($name) < 1 || mb_strlen($name) > 40) {
            $errors['name'] = 'The label name must be between 1 and 40 characters.';
        } elseif ($this->app->labels()->nameTaken($this->workspaceId(), $name, $labelId)) {
            $errors['name'] = 'A label with this name already exists.';
        }

        if (!in_array($color, Label::COLORS, true)) {
            $color = Label::COLORS[0];
        }

        return [$name, $color, $errors];
    }

    private function findLabel(): Label
    {
        return $this->app->labels()->find($this->workspaceId(), (int) $this->request->param('label'))
            ?? throw HttpException::notFound('This label does not exist.');
    }
}
