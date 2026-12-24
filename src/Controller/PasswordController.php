<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\Response;

final class PasswordController extends Controller
{
    public const MIN_LENGTH = 8;

    public static function passwordErrors(string $password, string $confirmation): array
    {
        if (strlen($password) < self::MIN_LENGTH) {
            return ['password' => 'Use at least ' . self::MIN_LENGTH . ' characters for your password.'];
        }

        if (strlen($password) > 72) {
            return ['password' => 'Use 72 characters or fewer for your password.'];
        }

        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return ['password' => 'Your password needs at least one letter and one number.'];
        }

        if (!hash_equals($password, $confirmation)) {
            return ['password_confirmation' => 'The two passwords do not match.'];
        }

        return [];
    }

    public function showForgot(): Response
    {
        return $this->view('auth/forgot-password', ['title' => 'Reset your password'], 'layouts/auth');
    }

    public function sendLink(): Response
    {
        $email = mb_strtolower((string) $this->request->input('email', ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->invalid(['email' => 'Enter a valid email address.'], $this->redirect('forgot-password'));
        }

        $resets = $this->app->passwordResets();
        $this->app->afterResponse(static fn () => $resets->sendLink($email));
        $this->app->session()->set('reset_requested_for', $email);

        return $this->redirect('forgot-password', ['sent' => 1]);
    }

    public function showReset(): Response
    {
        $token = (string) $this->request->query('token', '');
        $user = $this->app->passwordResets()->findUserByToken($token);

        return $this->view('auth/reset-password', [
            'title' => 'Choose a new password',
            'token' => $token,
            'valid' => $user !== null,
            'email' => $user?->email,
        ], 'layouts/auth');
    }

    public function reset(): Response
    {
        $token = (string) $this->request->input('token', '');
        $password = $this->request->raw('password');
        $errors = self::passwordErrors($password, $this->request->raw('password_confirmation'));

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('reset-password', ['token' => $token]));
        }

        $user = $this->app->passwordResets()->reset($token, $password);

        if ($user === null) {
            return $this->invalid(['token' => 'This reset link is invalid or has expired. Request a new one.'], $this->redirect('forgot-password'));
        }

        $this->app->auth()->logout();
        $this->app->session()->flash('success', 'Your password has been changed. Log in with your new password.');

        return $this->redirect('login');
    }
}
