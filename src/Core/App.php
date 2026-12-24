<?php

declare(strict_types=1);

namespace Kanso\Core;

use Kanso\Auth\Auth;
use Kanso\Auth\LoginThrottle;
use Kanso\Auth\PasswordResetService;
use Kanso\Domain\User;
use Kanso\Http\HttpException;
use Kanso\Http\Request;
use Kanso\Http\Response;
use Kanso\Http\Router;
use Kanso\Mail\LogMailer;
use Kanso\Mail\Mailer;
use Kanso\Mail\SmtpMailer;
use Kanso\Repository\ActivityRepository;
use Kanso\Repository\CommentRepository;
use Kanso\Repository\InsightsRepository;
use Kanso\Repository\IssueRepository;
use Kanso\Repository\LabelRepository;
use Kanso\Repository\PriorityRepository;
use Kanso\Repository\ProjectRepository;
use Kanso\Repository\RoleRepository;
use Kanso\Repository\StatusRepository;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;
use Kanso\Service\InvitationService;
use Kanso\Service\WorkspaceService;
use Kanso\Service\IssueService;
use Throwable;

final class App
{
    private static ?self $instance = null;

    private array $services = [];
    private ?Request $request = null;
    private array $afterResponse = [];

    private function __construct(private readonly string $root, private readonly Config $config)
    {
    }

    public static function boot(string $root): self
    {
        $config = Config::fromEnvFile($root . '/.env');

        date_default_timezone_set($config->get('APP_TIMEZONE', 'UTC'));
        error_reporting(E_ALL);
        ini_set('display_errors', $config->bool('APP_DEBUG') ? '1' : '0');
        ini_set('log_errors', '1');

        return self::$instance = new self($root, $config);
    }

    public static function instance(): self
    {
        return self::$instance ?? throw new \LogicException('The application has not been booted.');
    }

    public function run(Request $request): void
    {
        $this->request = $request;
        $this->sendSecurityHeaders();

        try {
            $this->session()->start($request->isSecure());
            $this->view()->share('currentRoute', $request->route());
            $response = $this->dispatch($request);
        } catch (HttpException $exception) {
            $response = $this->renderError($exception->status(), $exception->getMessage());
        } catch (Throwable $exception) {
            error_log((string) $exception);
            $message = $this->config->bool('APP_DEBUG') ? $exception->getMessage() : 'Something went wrong on our side.';
            $response = $this->renderError(500, $message);
        }

        $response->send();
        $this->runAfterResponse();
    }

    public function afterResponse(callable $job): void
    {
        $this->afterResponse[] = $job;
    }

    private function runAfterResponse(): void
    {
        if ($this->afterResponse === []) {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }

        ignore_user_abort(true);

        foreach ($this->afterResponse as $job) {
            try {
                $job();
            } catch (Throwable $exception) {
                error_log((string) $exception);
            }
        }
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function root(): string
    {
        return $this->root;
    }

    public function request(): ?Request
    {
        return $this->request;
    }

    public function db(): Database
    {
        return $this->services[Database::class] ??= new Database($this->config);
    }

    public function session(): Session
    {
        return $this->services[Session::class] ??= new Session();
    }

    public function csrf(): Csrf
    {
        return $this->services[Csrf::class] ??= new Csrf($this->session());
    }

    public function view(): View
    {
        return $this->services[View::class] ??= new View($this->root . '/views');
    }

    public function auth(): Auth
    {
        return $this->services[Auth::class] ??= new Auth($this->session(), $this->users(), $this->roles(), $this->workspaces());
    }

    public function throttle(): LoginThrottle
    {
        return $this->services[LoginThrottle::class] ??= new LoginThrottle($this->db());
    }

    public function passwordResets(): PasswordResetService
    {
        return $this->services[PasswordResetService::class] ??= new PasswordResetService(
            $this->db(),
            $this->users(),
            $this->mailer(),
            $this->view(),
            $this->config
        );
    }

    public function mailer(): Mailer
    {
        $smtpReady = $this->config->get('MAIL_HOST') !== null
            && $this->config->get('MAIL_USERNAME') !== null
            && $this->config->get('MAIL_FROM_ADDRESS') !== null;

        return $this->services[Mailer::class] ??= $smtpReady
            ? SmtpMailer::fromConfig($this->config)
            : new LogMailer(sys_get_temp_dir() . '/kanso-mail.log');
    }

    public function users(): UserRepository
    {
        return $this->services[UserRepository::class] ??= new UserRepository($this->db());
    }

    public function workspaces(): WorkspaceRepository
    {
        return $this->services[WorkspaceRepository::class] ??= new WorkspaceRepository($this->db());
    }

    public function workspaceService(): WorkspaceService
    {
        return $this->services[WorkspaceService::class] ??= new WorkspaceService($this->db(), $this->workspaces(), $this->labels(), $this->roles());
    }

    public function invitations(): InvitationService
    {
        return $this->services[InvitationService::class] ??= new InvitationService(
            $this->db(),
            $this->workspaces(),
            $this->users(),
            $this->mailer(),
            $this->view(),
            $this->config
        );
    }

    public function roles(): RoleRepository
    {
        return $this->services[RoleRepository::class] ??= new RoleRepository($this->db());
    }

    public function projects(): ProjectRepository
    {
        return $this->services[ProjectRepository::class] ??= new ProjectRepository($this->db());
    }

    public function issues(): IssueRepository
    {
        return $this->services[IssueRepository::class] ??= new IssueRepository($this->db(), $this->labels());
    }

    public function labels(): LabelRepository
    {
        return $this->services[LabelRepository::class] ??= new LabelRepository($this->db());
    }

    public function statuses(): StatusRepository
    {
        return $this->services[StatusRepository::class] ??= new StatusRepository($this->db());
    }

    public function priorities(): PriorityRepository
    {
        return $this->services[PriorityRepository::class] ??= new PriorityRepository($this->db());
    }

    public function comments(): CommentRepository
    {
        return $this->services[CommentRepository::class] ??= new CommentRepository($this->db());
    }

    public function activities(): ActivityRepository
    {
        return $this->services[ActivityRepository::class] ??= new ActivityRepository($this->db());
    }

    public function insights(): InsightsRepository
    {
        return $this->services[InsightsRepository::class] ??= new InsightsRepository($this->db());
    }

    public function issueService(): IssueService
    {
        return $this->services[IssueService::class] ??= new IssueService(
            $this->db(),
            $this->issues(),
            $this->projects(),
            $this->labels(),
            $this->statuses(),
            $this->priorities(),
            $this->activities(),
            $this->workspaces(),
            $this->users()
        );
    }

    public function layoutData(User $user): array
    {
        $auth = $this->auth();
        $workspace = $auth->workspace();

        return [
            'user' => $user,
            'currentWorkspace' => $workspace,
            'userWorkspaces' => $auth->workspaces(),
            'workspaceProjects' => $workspace ? $this->projects()->forWorkspace($workspace->id) : [],
            'workspaceLabels' => $workspace ? $this->labels()->forWorkspace($workspace->id) : [],
            'workspaceMembers' => $workspace ? $this->workspaces()->members($workspace->id) : [],
            'statuses' => $this->statuses()->all(),
            'priorities' => $this->priorities()->all(),
            'inboxCount' => $workspace ? $this->issues()->countDueSoon($workspace->id) : 0,
        ];
    }

    private function dispatch(Request $request): Response
    {
        $router = new Router();
        (require $this->root . '/src/routes.php')($router);

        $route = $router->match($request);

        if ($route === null) {
            throw HttpException::notFound();
        }

        if ($request->isPost() && !$this->csrf()->isValid($request->input('_token') ?? $request->header('X-CSRF-Token'))) {
            throw HttpException::expired();
        }

        $auth = $this->auth();

        if ($route['access'] === 'guest' && $auth->check()) {
            return Response::redirect(url('dashboard'));
        }

        if ($route['access'] === 'auth' && !$auth->check()) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Your session has ended. Log in again.'], 401);
            }

            $this->session()->set('intended', $request->method() === 'GET' ? $_SERVER['REQUEST_URI'] ?? null : null);

            return Response::redirect(url('login'));
        }

        if ($route['access'] === 'superadmin' && !$auth->isSuperadmin()) {
            if (!$auth->check()) {
                return Response::redirect(url('login'));
            }

            throw HttpException::forbidden('The admin dashboard is only available to platform administrators.');
        }

        if ($route['permission'] !== null) {
            if ($auth->workspace() === null) {
                return Response::redirect(url('workspaces/new'));
            }

            if (!$auth->can($route['permission'])) {
                throw HttpException::forbidden();
            }
        }

        [$class, $method] = $route['handler'];
        $controller = new $class($this, $request->withRouteParams($route['params']));

        return $controller->{$method}();
    }

    private function renderError(int $status, string $message): Response
    {
        $titles = [
            403 => 'Access denied',
            404 => 'Page not found',
            405 => 'Method not allowed',
            419 => 'Session expired',
            429 => 'Too many attempts',
            500 => 'Server error',
        ];

        if ($this->request?->wantsJson()) {
            return Response::json(['error' => $message], $status);
        }

        try {
            $user = $this->auth()->user();
            $data = [
                'title' => $titles[$status] ?? 'Error',
                'status' => $status,
                'message' => $message,
            ];
            $body = $user !== null
                ? $this->view()->render('errors/error', $data + $this->layoutData($user), 'layouts/app')
                : $this->view()->render('errors/error', $data, 'layouts/auth');
        } catch (Throwable $exception) {
            error_log((string) $exception);
            $body = '<!DOCTYPE html><title>Error</title><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        }

        return Response::html($body, $status);
    }

    private function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' https://code.jquery.com https://cdn.jsdelivr.net; "
            . "style-src 'self' 'unsafe-inline' https://rsms.me; "
            . "font-src 'self' https://rsms.me; "
            . "img-src 'self' data:; connect-src 'self'; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
        );
    }
}
