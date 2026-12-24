<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\User;
use Kanso\Http\Response;
use Kanso\Mail\Message;
use Kanso\Support\Avatar;
use Throwable;

final class SettingsController extends Controller
{
    public function profile(): Response
    {
        return $this->view('settings/profile', [
            'title' => 'Settings',
            'permissions' => ($role = $this->app->auth()->workspace()?->role) !== null ? $this->app->roles()->permissionSlugs($role->id) : [],
        ]);
    }

    public function updateProfile(): Response
    {
        $user = $this->user();
        $name = (string) $this->request->input('name', '');
        $email = mb_strtolower((string) $this->request->input('email', ''));
        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Enter your name (2 to 80 characters).';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->app->users()->emailExists($email, $user->id)) {
            $errors['email'] = 'Another account already uses this email.';
        }

        $emailChanged = $email !== mb_strtolower($user->email);

        if ($emailChanged && !isset($errors['email']) && !password_verify($this->request->raw('current_password'), $user->passwordHash)) {
            $errors['current_password'] = 'Enter your current password to change your email.';
        }

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('settings'));
        }

        $this->app->users()->updateProfile($user->id, $name, $email);

        if ($emailChanged) {
            $this->notifyEmailChange($user, $email);
        }

        return $this->success('Profile saved', $this->redirect('settings'));
    }

    public function updateAvatar(): Response
    {
        $avatar = (string) $this->request->input('avatar', '');

        if (!Avatar::exists($avatar)) {
            return $this->invalid(['avatar' => 'Choose one of the available avatars.'], $this->redirect('settings'));
        }

        $this->app->users()->updateAvatar($this->user()->id, $avatar);

        return $this->success('Avatar updated', $this->redirect('settings'));
    }

    public function updatePassword(): Response
    {
        $user = $this->user();

        if (!password_verify($this->request->raw('current_password'), $user->passwordHash)) {
            return $this->invalid(['current_password' => 'Your current password is incorrect.'], $this->redirect('settings'));
        }

        $password = $this->request->raw('password');
        $errors = PasswordController::passwordErrors($password, $this->request->raw('password_confirmation'));

        if ($errors !== []) {
            return $this->invalid($errors, $this->redirect('settings'));
        }

        $this->app->users()->updatePassword($user->id, $password);
        $this->app->session()->regenerate();
        $this->app->auth()->passwordChanged();

        return $this->success('Password changed', $this->redirect('settings'));
    }

    private function notifyEmailChange(User $user, string $newEmail): void
    {
        $data = [
            'user' => $user,
            'newEmail' => $newEmail,
            'when' => date('F j, Y \\a\\t H:i'),
            'appName' => $this->app->config()->get('APP_NAME', 'Kanso'),
        ];

        try {
            $this->app->mailer()->send(new Message(
                $user->email,
                $user->name,
                'Your Kanso email address was changed',
                $this->app->view()->render('emails/email-changed', $data, null),
                $this->app->view()->render('emails/email-changed-text', $data, null)
            ));
        } catch (Throwable $exception) {
            error_log('Email change notice failed: ' . $exception->getMessage());
        }
    }
}
