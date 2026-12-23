<?php

declare(strict_types=1);

namespace Kanso\Controller\Admin;

use Kanso\Controller\Controller;
use Kanso\Domain\Role;
use Kanso\Http\Response;

final class RoleController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/roles', [
            'title' => 'Roles and permissions',
            'roles' => $this->app->roles()->all(),
            'permissions' => $this->app->roles()->permissions(),
            'matrix' => $this->app->roles()->matrix(),
            'memberCounts' => $this->app->roles()->memberCounts(),
        ]);
    }

    public function update(): Response
    {
        $repository = $this->app->roles();
        $permissions = $repository->permissions();
        $validIds = array_map('intval', array_column($permissions, 'id'));
        $protectedIds = array_map('intval', array_column(
            array_filter($permissions, static fn (array $permission) => in_array($permission['slug'], Role::PROTECTED_ADMIN_PERMISSIONS, true)),
            'id'
        ));
        $submitted = $this->request->all()['grants'] ?? [];

        foreach ($repository->all() as $role) {
            $granted = is_array($submitted[$role->id] ?? null) ? array_map('intval', $submitted[$role->id]) : [];
            $granted = array_values(array_intersect($granted, $validIds));

            if ($role->isAdmin()) {
                $granted = array_values(array_unique([...$granted, ...$protectedIds]));
            }

            $repository->syncPermissions($role->id, $granted);
        }

        return $this->success('Permissions saved', $this->redirect('admin/roles'));
    }
}
