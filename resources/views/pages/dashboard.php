<section class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <span class="sidebar-label"><?= e(ucfirst($role)) ?> portal</span>
        <?php
        $links = [
            'student' => ['dashboard' => 'Dashboard', 'profile' => 'Profile', 'my-events' => 'My events', 'my-teams' => 'My teams', 'my-matches' => 'My matches', 'certificates' => 'Certificates', 'notifications' => 'Notifications', 'settings' => 'Settings'],
            'organizer' => ['dashboard' => 'Dashboard', 'create-tournament' => 'Create tournament', 'manage-tournaments' => 'Manage tournaments', 'registrations' => 'Registrations', 'teams' => 'Teams', 'fixtures' => 'Fixtures', 'results' => 'Results', 'analytics' => 'Analytics', 'certificates' => 'Certificates'],
            'referee' => ['dashboard' => 'Dashboard', 'matches' => 'Matches', 'submit-result' => 'Submit result', 'history' => 'History'],
            'admin' => ['dashboard' => 'Dashboard', 'users' => 'Users', 'colleges' => 'Colleges', 'organizers' => 'Organizers', 'tournaments' => 'Tournaments', 'sports' => 'Sports', 'reports' => 'Reports', 'announcements' => 'Announcements', 'settings' => 'Settings', 'audit-logs' => 'Audit logs'],
        ];
        ?>
        <?php foreach ($links[$role] as $slug => $label): ?>
            <a class="<?= $page === $slug ? 'active' : '' ?>" href="<?= e(url('/' . $role . '/' . $slug)) ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </aside>
    <div class="dashboard-content">
        <div class="dashboard-heading">
            <div><span class="eyebrow"><?= e(ucfirst($role)) ?> PORTAL</span><h1><?= e($title) ?></h1></div>
            <div class="user-chip"><span><?= e(substr($user['name'], 0, 1)) ?></span><?= e($user['name']) ?></div>
        </div>
        <?php if ($page === 'dashboard'): ?>
            <div class="stat-grid">
                <article><i class="bi bi-trophy"></i><span>Tournaments</span><strong>—</strong></article>
                <article><i class="bi bi-people"></i><span>Teams</span><strong>—</strong></article>
                <article><i class="bi bi-calendar-check"></i><span>Matches</span><strong>—</strong></article>
                <article><i class="bi bi-bell"></i><span>Notifications</span><strong>—</strong></article>
            </div>
            <div class="dashboard-panel">
                <h2>Getting started</h2>
                <p>Complete the database setup, then use this portal to manage your Campus Clash activity.</p>
                <?php if ($role === 'organizer'): ?>
                    <a class="btn btn-primary" href="<?= e(url('/organizer/create-tournament')) ?>">Create tournament</a>
                <?php elseif ($role === 'student'): ?>
                    <a class="btn btn-primary" href="<?= e(url('/tournaments')) ?>">Discover tournaments</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dashboard-panel">
                <h2><?= e($title) ?></h2>
                <p>This portal module is ready for database-backed records and workflow actions.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

