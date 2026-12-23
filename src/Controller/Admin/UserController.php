<?php

declare(strict_types=1);

namespace Kanso\Controller\Admin;

use Kanso\Controller\Controller;
use Kanso\Domain\User;
use Kanso\Http\HttpException;
use Kanso\Http\Response;

final class UserController extends Controller
{
    public function index(): Response
    {
        $search = mb_substr((string) $this->request->query('q', ''), 0, 100);

        return $this->view('admin/users', [
            'title' => 'Users',
            'search' => $search,
            'rows' => $this->app->users()->platformList($search),
        ]);
    }

    public function toggleSuperadmin(): Response
    {
        $target = $this->findUser();

        if ($target->id === $this->user()->id) {
            return $this->invalid(['user' => 'You cannot change your own platform role.'], $this->redirect('admin/users'));
        }

        if ($target->isSuperadmin && $this->app->users()->countActiveSuperadmins() <= 1) {
            return $this->invalid(['user' => 'The platform needs at least one superadmin.'], $this->redirect('admin/users'));
        }

        $this->app->users()->setSuperadmin($target->id, !$target->isSuperadmin);
        $message = $target->isSuperadmin ? "{$target->name} is no longer a superadmin" : "{$target->name} is now a superadmin";

        return $this->success($message, $this->redirect('admin/users'));
    }

    public function toggleActive(): Response
    {
        $target = $this->findUser();

        if ($target->id === $this->user()->id) {
            return $this->invalid(['user' => 'You cannot deactivate your own account.'], $this->redirect('admin/users'));
        }

        if ($target->isActive && $target->isSuperadmin && $this->app->users()->countActiveSuperadmins() <= 1) {
            return $this->invalid(['user' => 'The platform needs at least one active superadmin.'], $this->redirect('admin/users'));
        }

        $this->app->users()->setActive($target->id, !$target->isActive);
        $message = $target->isActive ? "{$target->name} was deactivated" : "{$target->name} was reactivated";

        return $this->success($message, $this->redirect('admin/users'));
    }

    private function findUser(): User
    {
        return $this->app->users()->find((int) $this->request->param('user'))
            ?? throw HttpException::notFound('This user does not exist.');
    }
}
