<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Core\App;
use Kanso\Domain\User;
use Kanso\Domain\Workspace;
use Kanso\Http\HttpException;
use Kanso\Http\Request;
use Kanso\Http\Response;

abstract class Controller
{
    public function __construct(protected readonly App $app, protected readonly Request $request)
    {
    }

    protected function view(string $template, array $data = [], ?string $layout = 'layouts/app', int $status = 200): Response
    {
        if ($layout === 'layouts/app') {
            $data += $this->workspace();
        }

        return Response::html($this->app->view()->render($template, $data, $layout), $status);
    }

    protected function workspace(): array
    {
        return $this->app->layoutData($this->user());
    }

    protected function currentWorkspace(): Workspace
    {
        return $this->app->auth()->workspace() ?? throw HttpException::forbidden('Choose a workspace first.');
    }

    protected function workspaceId(): int
    {
        return $this->currentWorkspace()->id;
    }

    protected function redirect(string $route, array $query = []): Response
    {
        return Response::redirect(url($route, $query));
    }

    protected function back(string $fallbackRoute = 'dashboard'): Response
    {
        $referer = $this->request->referer();

        if ($referer !== null) {
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $host = $this->request->header('Host');

            if ($refererHost !== null && $host !== null && strcasecmp($refererHost, explode(':', $host)[0]) === 0) {
                return Response::redirect($referer);
            }
        }

        return $this->redirect($fallbackRoute);
    }

    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function user(): User
    {
        return $this->app->auth()->user() ?? throw HttpException::forbidden();
    }

    protected function authorize(string $permission): void
    {
        if (!$this->app->auth()->can($permission)) {
            throw HttpException::forbidden();
        }
    }

    protected function flash(string $type, string $message): void
    {
        $this->app->session()->flash($type, $message);
    }

    protected function success(string $message, Response $redirect, array $payload = []): Response
    {
        if ($this->request->wantsJson()) {
            return $this->json(['ok' => true, 'message' => $message] + $payload);
        }

        $this->flash('success', $message);

        return $redirect;
    }

    protected function invalid(array $errors, ?Response $redirect = null): Response
    {
        if ($this->request->wantsJson()) {
            return $this->json(['ok' => false, 'errors' => $errors, 'error' => reset($errors) ?: 'Check the form.'], 422);
        }

        foreach ($errors as $message) {
            $this->flash('error', $message);
        }

        $this->app->session()->flashInput($this->request->all());

        return $redirect ?? $this->back();
    }
}
