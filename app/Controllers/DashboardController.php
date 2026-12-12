<?php

declare(strict_types=1);

namespace App\Controllers;

use App\View;

final class DashboardController
{
    public function show(string $role, string $page): void
    {
        require_role($role);
        $titles = [
            'dashboard' => 'Dashboard',
            'profile' => 'Profile',
            'my-events' => 'My events',
            'my-teams' => 'My teams',
            'my-matches' => 'My matches',
            'certificates' => 'Certificates',
            'notifications' => 'Notifications',
            'settings' => 'Settings',
            'create-tournament' => 'Create tournament',
            'manage-tournaments' => 'Manage tournaments',
            'registrations' => 'Registrations',
            'teams' => 'Teams',
            'fixtures' => 'Fixtures',
            'results' => 'Results',
            'analytics' => 'Analytics',
            'matches' => 'Matches',
            'submit-result' => 'Submit result',
            'history' => 'History',
            'users' => 'Users',
            'colleges' => 'Colleges',
            'organizers' => 'Organizers',
            'tournaments' => 'Tournaments',
            'sports' => 'Sports',
            'reports' => 'Reports',
            'announcements' => 'Announcements',
            'audit-logs' => 'Audit logs',
        ];
        View::render('pages/dashboard', [
            'title' => $titles[$page] ?? 'Dashboard',
            'role' => $role,
            'page' => $page,
            'user' => current_user(),
        ]);
    }
}

