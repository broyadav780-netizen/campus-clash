<?php

declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\PublicController;
use App\Controllers\TeamController;
use App\Controllers\TournamentController;
use App\Controllers\TournamentRegistrationController;

$public = new PublicController();
$auth = new AuthController();
$dashboard = new DashboardController();
$tournaments = new TournamentController();
$teams = new TeamController();
$registration = new TournamentRegistrationController();
$api = new ApiController();

$router->get('/', fn () => $public->home());
$router->get('/tournaments', fn () => $public->tournaments());
$router->get('/tournament-details', fn () => $public->tournamentDetails());

foreach (['about', 'sports', 'esports', 'colleges', 'leaderboard', 'live-matches',
          'contact', 'privacy-policy', 'terms'] as $page) {
    $router->get('/' . $page, fn () => $public->staticPage($page));
}

$router->get('/login', fn () => $auth->showLogin());
$router->post('/login', fn () => $auth->login());
$router->get('/register', fn () => $auth->showRegister());
$router->post('/register', fn () => $auth->register());
$router->post('/resend-verification', fn () => $auth->resendVerification());
$router->get('/forgot-password', fn () => $auth->showForgot());
$router->post('/forgot-password', fn () => $auth->forgot());
$router->get('/reset-password', fn () => $auth->showReset());
$router->post('/reset-password', fn () => $auth->reset());
$router->get('/verify-email', fn () => $auth->verify());
$router->post('/logout', fn () => $auth->logout());

$rolePages = [
    'student' => ['dashboard', 'profile', 'my-events', 'my-teams', 'my-matches',
                  'certificates', 'notifications', 'settings'],
    'organizer' => ['dashboard', 'create-tournament', 'manage-tournaments',
                    'registrations', 'teams', 'fixtures', 'results', 'analytics',
                    'certificates'],
    'referee' => ['dashboard', 'matches', 'submit-result', 'history'],
    'admin' => ['dashboard', 'users', 'colleges', 'organizers', 'tournaments',
                'sports', 'reports', 'announcements', 'settings', 'audit-logs'],
];
foreach ($rolePages as $role => $pages) {
    foreach ($pages as $page) {
        $router->get(
            '/' . $role . '/' . $page,
            fn () => $dashboard->show($role, $page)
        );
    }
}

$router->get('/organizer/create-tournament', fn () => $tournaments->showCreate());
$router->post('/organizer/tournaments/create', fn () => $tournaments->create());
$router->post('/organizer/tournaments/publish', fn () => $tournaments->publish());
$router->post('/organizer/registrations/review', fn () => $tournaments->reviewRegistration());
$router->post('/tournament/register', fn () => $registration->register());
$router->post('/organizer/tournaments/generate-fixtures', fn () => $tournaments->generateFixtures());
$router->post('/referee/results/submit', fn () => $tournaments->submitResult());
$router->post('/organizer/results/verify', fn () => $tournaments->verifyResult());
$router->post('/student/teams/create', fn () => $teams->create());
$router->post('/student/teams/invite', fn () => $teams->invite());
$router->post('/student/teams/respond', fn () => $teams->respond());
$router->get('/api/tournaments', fn () => $api->tournaments());
$router->get('/api/live-matches', fn () => $api->liveMatches());

