<?php

declare(strict_types=1);

namespace Kanso\Controller\Admin;

use Kanso\Controller\Controller;
use Kanso\Http\Response;

final class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $insights = $this->app->insights();
        $monthly = $insights->platformMonthly(6);

        return $this->view('admin/dashboard', [
            'title' => 'Admin',
            'charts' => true,
            'totals' => $insights->platform(),
            'recentUsers' => array_slice($this->app->users()->platformList(), 0, 6),
            'recentWorkspaces' => array_slice($this->app->workspaces()->platformList(), 0, 6),
            'chartData' => [
                'monthly' => [
                    'labels' => array_column($monthly, 'label'),
                    'users' => array_column($monthly, 'users'),
                    'issues' => array_column($monthly, 'issues'),
                ],
            ],
        ]);
    }
}
