<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\Response;

final class InvitationController extends Controller
{
    public function show(): Response
    {
        $token = (string) $this->request->query('token', '');
        $invitation = $this->app->invitations()->findByToken($token);
        $auth = $this->app->auth();

        if ($invitation === null) {
            return $this->view('auth/invitation', ['title' => 'Invitation', 'invitation' => null, 'token' => $token], $auth->check() ? 'layouts/app' : 'layouts/auth');
        }

        if (!$auth->check()) {
            $this->app->session()->set(AuthController::PENDING_INVITE_KEY, $token);
            $hasAccount = $this->app->users()->findByEmail($invitation->email) !== null;

            return $this->redirect($hasAccount ? 'login' : 'register');
        }

        $user = $this->user();

        if (strcasecmp($user->email, $invitation->email) !== 0) {
            return $this->view('auth/invitation', ['title' => 'Invitation', 'invitation' => $invitation, 'token' => $token]);
        }

        $this->app->invitations()->accept($token, $user);
        $this->app->auth()->switchTo($invitation->workspaceId);

        return $this->success("You joined {$invitation->workspaceName}", $this->redirect('dashboard'));
    }
}
