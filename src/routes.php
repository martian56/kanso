<?php

declare(strict_types=1);

use Kanso\Controller\Admin\AdminDashboardController;
use Kanso\Controller\Admin\RoleController;
use Kanso\Controller\Admin\UserController;
use Kanso\Controller\Admin\WorkspaceAdminController;
use Kanso\Controller\AuthController;
use Kanso\Controller\DashboardController;
use Kanso\Controller\ExportController;
use Kanso\Controller\InboxController;
use Kanso\Controller\InsightsController;
use Kanso\Controller\InvitationController;
use Kanso\Controller\IssueController;
use Kanso\Controller\LabelController;
use Kanso\Controller\MemberController;
use Kanso\Controller\PasswordController;
use Kanso\Controller\ProjectController;
use Kanso\Controller\SearchController;
use Kanso\Controller\SettingsController;
use Kanso\Controller\WorkspaceController;
use Kanso\Http\Router;

return static function (Router $router): void {
    $router->get('', [DashboardController::class, 'home'], ['access' => 'public']);

    $router->get('login', [AuthController::class, 'showLogin'], ['access' => 'guest']);
    $router->post('login', [AuthController::class, 'login'], ['access' => 'guest']);
    $router->get('register', [AuthController::class, 'showRegister'], ['access' => 'guest']);
    $router->post('register', [AuthController::class, 'register'], ['access' => 'guest']);
    $router->post('logout', [AuthController::class, 'logout']);

    $router->get('forgot-password', [PasswordController::class, 'showForgot'], ['access' => 'guest']);
    $router->post('forgot-password', [PasswordController::class, 'sendLink'], ['access' => 'guest']);
    $router->get('reset-password', [PasswordController::class, 'showReset'], ['access' => 'public']);
    $router->post('reset-password', [PasswordController::class, 'reset'], ['access' => 'public']);
    $router->get('invite', [InvitationController::class, 'show'], ['access' => 'public']);

    $router->get('workspaces/new', [WorkspaceController::class, 'create']);
    $router->post('workspaces', [WorkspaceController::class, 'store']);
    $router->post('workspace/switch', [WorkspaceController::class, 'switch']);
    $router->get('workspace/settings', [WorkspaceController::class, 'settings'], ['can' => 'workspace.manage']);
    $router->post('workspace/settings', [WorkspaceController::class, 'update'], ['can' => 'workspace.manage']);
    $router->post('workspace/delete', [WorkspaceController::class, 'destroy'], ['can' => 'workspace.manage']);
    $router->post('workspace/leave', [WorkspaceController::class, 'leave'], ['can' => 'issues.view']);

    $router->get('members', [MemberController::class, 'index'], ['can' => 'issues.view']);
    $router->post('members', [MemberController::class, 'invite'], ['can' => 'members.manage']);
    $router->post('member/{user}/role', [MemberController::class, 'changeRole'], ['can' => 'members.manage']);
    $router->post('member/{user}/remove', [MemberController::class, 'remove'], ['can' => 'members.manage']);
    $router->post('invitation/{invitation}/revoke', [MemberController::class, 'revokeInvitation'], ['can' => 'members.manage']);

    $router->get('dashboard', [DashboardController::class, 'index'], ['can' => 'issues.view']);
    $router->post('dashboard/status', [DashboardController::class, 'updateStatus'], ['can' => 'issues.update']);
    $router->get('inbox', [InboxController::class, 'index'], ['can' => 'issues.view']);
    $router->get('search', [SearchController::class, 'index'], ['can' => 'issues.view']);

    $router->get('my-issues', [IssueController::class, 'mine'], ['can' => 'issues.view']);
    $router->get('issues', [IssueController::class, 'index'], ['can' => 'issues.view']);
    $router->get('issues/new', [IssueController::class, 'create'], ['can' => 'issues.create']);
    $router->post('issues', [IssueController::class, 'store'], ['can' => 'issues.create']);
    $router->get('issues/export', [ExportController::class, 'csv'], ['can' => 'export.data']);
    $router->get('issues/print', [ExportController::class, 'printable'], ['can' => 'export.data']);
    $router->get('issue/{issue}', [IssueController::class, 'show'], ['can' => 'issues.view']);
    $router->post('issue/{issue}', [IssueController::class, 'update'], ['can' => 'issues.update']);
    $router->post('issue/{issue}/comments', [IssueController::class, 'comment'], ['can' => 'comments.create']);
    $router->post('issue/{issue}/comment/{comment}', [IssueController::class, 'updateComment'], ['can' => 'comments.create']);
    $router->post('issue/{issue}/comment/{comment}/delete', [IssueController::class, 'deleteComment'], ['can' => 'issues.view']);
    $router->post('issue/{issue}/archive', [IssueController::class, 'archive'], ['can' => 'issues.delete']);
    $router->post('issue/{issue}/restore', [IssueController::class, 'restore'], ['can' => 'issues.delete']);
    $router->post('issue/{issue}/delete', [IssueController::class, 'destroy'], ['can' => 'issues.delete']);

    $router->get('projects', [ProjectController::class, 'index'], ['can' => 'issues.view']);
    $router->get('projects/new', [ProjectController::class, 'create'], ['can' => 'projects.manage']);
    $router->post('projects', [ProjectController::class, 'store'], ['can' => 'projects.manage']);
    $router->get('project/{project}', [IssueController::class, 'project'], ['can' => 'issues.view']);
    $router->get('project/{project}/edit', [ProjectController::class, 'edit'], ['can' => 'projects.manage']);
    $router->post('project/{project}', [ProjectController::class, 'update'], ['can' => 'projects.manage']);
    $router->post('project/{project}/delete', [ProjectController::class, 'destroy'], ['can' => 'projects.manage']);

    $router->get('labels', [LabelController::class, 'index'], ['can' => 'issues.view']);
    $router->post('labels', [LabelController::class, 'store'], ['can' => 'labels.manage']);
    $router->post('label/{label}', [LabelController::class, 'update'], ['can' => 'labels.manage']);
    $router->post('label/{label}/delete', [LabelController::class, 'destroy'], ['can' => 'labels.manage']);

    $router->get('insights', [InsightsController::class, 'index'], ['can' => 'insights.view']);

    $router->get('settings', [SettingsController::class, 'profile']);
    $router->post('settings/profile', [SettingsController::class, 'updateProfile']);
    $router->post('settings/password', [SettingsController::class, 'updatePassword']);
    $router->post('settings/avatar', [SettingsController::class, 'updateAvatar']);

    $router->get('admin', [AdminDashboardController::class, 'index'], ['access' => 'superadmin']);
    $router->get('admin/users', [UserController::class, 'index'], ['access' => 'superadmin']);
    $router->post('admin/user/{user}/superadmin', [UserController::class, 'toggleSuperadmin'], ['access' => 'superadmin']);
    $router->post('admin/user/{user}/status', [UserController::class, 'toggleActive'], ['access' => 'superadmin']);
    $router->get('admin/workspaces', [WorkspaceAdminController::class, 'index'], ['access' => 'superadmin']);
    $router->get('admin/workspace/{workspace}', [WorkspaceAdminController::class, 'show'], ['access' => 'superadmin']);
    $router->get('admin/roles', [RoleController::class, 'index'], ['access' => 'superadmin']);
    $router->post('admin/roles', [RoleController::class, 'update'], ['access' => 'superadmin']);
};
