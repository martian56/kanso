<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Invitation;
use Kanso\Domain\User;
use Kanso\Http\Response;

final class AuthController extends Controller
{
    public const PENDING_INVITE_KEY = 'pending_invite';


    public function showLogin(): Response
    {
        return $this->view('auth/login', ['title' => 'Log in', 'invitation' => $this->pendingInvitation()], 'layouts/auth');
    }

    public function login(): Response
    {
        $email = mb_strtolower((string) $this->request->input('email', ''));
        $password = $this->request->raw('password');
        $throttle = $this->app->throttle();

        if ($email === '' || $password === '') {
            return $this->invalid(['email' => 'Enter your email and password.'], $this->redirect('login'));
        }

        if ($throttle->tooManyAttempts($email, $this->request->ip())) {
            return $this->invalid([
                'email' => 'Too many failed attempts. Try again in ' . $throttle->windowMinutes() . ' minutes or reset your password.',
            ], $this->redirect('login'));
        }

        $user = $this->app->auth()->attempt($email, $password);

        if ($user === null) {
            $throttle->hit($email, $this->request->ip());

            return $this->invalid(['email' => 'The email or password is incorrect.'], $this->redirect('login'));
        }

        if (!$user->isActive) {
            return $this->invalid(['email' => 'This account has been deactivated. Contact the platform administrator.'], $this->redirect('login'));
        }

        $throttle->clear($email);
        $this->app->auth()->login($user);
        $this->app->csrf()->rotate();

        if ($this->acceptPendingInvitation($user)) {
            return $this->redirect('dashboard');
        }

        $intended = $this->app->session()->get('intended');
        $this->app->session()->forget('intended');

        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            return Response::redirect($intended);
        }

        return $this->redirect('dashboard');
    }

    public function showRegister(): Response
    {
        return $this->view('auth/register', ['title' => 'Create your account', 'invitation' => $this->pendingInvitation()], 'layouts/auth');
    }

    public function register(): Response
    {
        $name = (string) $this->request->input('name', '');
        $email = mb_strtolower((string) $this->request->input('email', ''));
        $password = $this->request->raw('password');
        $workspaceName = (string) $this->request->input('workspace', '');
        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Enter your name (2 to 80 characters).';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->app->users()->emailExists($email)) {
            $errors['email'] = 'An account with this email already exists. Log in instead.';
        }

        if ($workspaceName === '') {
            $workspaceName = explode(' ', trim($name))[0] . "'s workspace";
        }

        if (mb_strlen($workspaceName) < 2 || mb_strlen($workspaceName) > 60) {
            $errors['workspace'] = 'The workspace name must be between 2 and 60 characters.';
        }

        $errors += PasswordController::passwordErrors($password, $this->request->raw('password_confirmation'));

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('register'));
        }

        $userId = $this->app->users()->create($name, $email, $password);
        $this->app->workspaceService()->create($workspaceName, $userId);

        $user = $this->app->users()->find($userId);
        $this->app->auth()->login($user);
        $this->app->csrf()->rotate();

        if ($this->acceptPendingInvitation($user)) {
            return $this->redirect('dashboard');
        }

        $this->flash('success', 'Welcome to Kanso. Create your first project to get started.');

        return $this->redirect('projects/new');
    }

    public function logout(): Response
    {
        $this->app->auth()->logout();

        return $this->redirect('login');
    }


    private function pendingInvitation(): ?Invitation
    {
        $token = $this->app->session()->get(self::PENDING_INVITE_KEY);

        return is_string($token) ? $this->app->invitations()->findByToken($token) : null;
    }

    private function acceptPendingInvitation(User $user): bool
    {
        $session = $this->app->session();
        $token = $session->get(self::PENDING_INVITE_KEY);
        $session->forget(self::PENDING_INVITE_KEY);

        if (!is_string($token)) {
            return false;
        }

        $invitation = $this->app->invitations()->accept($token, $user);

        if ($invitation === null) {
            $this->flash('error', 'The invitation was for a different email address or has expired.');

            return false;
        }

        $this->app->auth()->switchTo($invitation->workspaceId);
        $this->flash('success', "You joined {$invitation->workspaceName}.");

        return true;
    }
}
