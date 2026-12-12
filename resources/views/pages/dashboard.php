<?php
$links = [
    'student' => ['dashboard' => 'Overview', 'discover' => 'Discover', 'my-events' => 'My registrations', 'my-teams' => 'My teams', 'my-matches' => 'My matches', 'certificates' => 'Certificates', 'notifications' => 'Notifications', 'settings' => 'Settings'],
    'organizer' => ['dashboard' => 'Overview', 'manage-tournaments' => 'My tournaments', 'create-tournament' => 'Create tournament', 'registrations' => 'Registrations', 'teams' => 'Teams', 'fixtures' => 'Fixtures', 'results' => 'Results', 'analytics' => 'Analytics', 'certificates' => 'Certificates'],
    'referee' => ['dashboard' => 'Overview', 'matches' => 'Assigned matches', 'submit-result' => 'Submit result', 'history' => 'History'],
    'admin' => ['dashboard' => 'Overview', 'users' => 'Users', 'colleges' => 'Colleges', 'organizers' => 'Organizers', 'tournaments' => 'Tournaments', 'sports' => 'Sports', 'reports' => 'Reports', 'announcements' => 'Announcements', 'settings' => 'Settings', 'audit-logs' => 'Audit logs'],
];
?>
<section class="dashboard-shell">
    <aside class="dashboard-sidebar" aria-label="<?= e(ucfirst($role)) ?> navigation">
        <span class="sidebar-label"><?= e(ucfirst($role)) ?> portal</span>
        <?php foreach ($links[$role] as $slug => $label): ?>
            <?php $target = $slug === 'discover' ? '/tournaments' : '/' . $role . '/' . $slug; ?>
            <a class="<?= $page === $slug ? 'active' : '' ?>" href="<?= e(url($target)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </aside>
    <div class="dashboard-content">
        <div class="dashboard-heading">
            <div><span class="eyebrow"><?= e(strtoupper($role)) ?> PORTAL</span><h1><?= e($title) ?></h1></div>
            <div class="user-chip"><span><?= e(strtoupper(substr((string) $user['name'], 0, 1))) ?></span><?= e($user['name']) ?></div>
        </div>

        <?php if ($error): ?><div class="alert-box" role="alert"><?= e($error) ?></div><?php endif; ?>

        <?php if ($stats): ?>
            <div class="stat-grid">
                <?php foreach ($stats as $stat): ?>
                    <article><i class="bi <?= e($stat['icon']) ?>" aria-hidden="true"></i><span><?= e($stat['label']) ?></span><strong><?= e($stat['value']) ?></strong></article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($role === 'student' && $page === 'my-teams'): ?>
            <div class="dashboard-panel">
                <h2>Create a team</h2>
                <form method="post" action="<?= e(url('/student/teams/create')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <label>Team name<input type="text" name="name" maxlength="180" required></label>
                    <label>Sport<select name="sport_id" required><option value="">Choose a sport</option><?php foreach ($sports as $sport): ?><option value="<?= e($sport['id']) ?>"><?= e($sport['name']) ?> · <?= e(ucfirst($sport['category'])) ?></option><?php endforeach; ?></select></label>
                    <label>Description<input type="text" name="description" maxlength="1000"></label>
                    <button class="btn btn-primary" type="submit">Create team</button>
                </form>
            </div>
            <?php if ($teams): ?>
                <div class="team-grid">
                    <?php foreach ($teams as $team): ?>
                        <article class="dashboard-panel team-panel">
                            <h2><?= e($team['name']) ?></h2><p><?= e($team['sport']) ?> · <?= e($team['membership']) ?> · <?= e($team['roster_size']) ?> active members</p>
                            <?php if ($team['membership'] === 'Captain'): ?>
                                <form method="post" action="<?= e(url('/student/teams/invite')) ?>" class="inline-form">
                                    <?= csrf_field() ?><input type="hidden" name="team_id" value="<?= e($team['id']) ?>">
                                    <label>Invite student email<input type="email" name="email" autocomplete="email" required></label>
                                    <button class="btn btn-outline" type="submit">Invite member</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?><div class="empty-state compact"><p>You have no active teams yet.</p></div><?php endif; ?>

            <section class="dashboard-panel"><h2>Pending invitations</h2>
                <?php if ($invitations): ?>
                    <?php foreach ($invitations as $invitation): ?>
                        <div class="invitation-row"><span><strong><?= e($invitation['team']) ?></strong> · <?= e($invitation['sport']) ?> · invited by <?= e($invitation['invited_by']) ?></span>
                            <div class="invitation-actions">
                                <?php foreach (['accepted' => 'Accept', 'rejected' => 'Decline'] as $status => $label): ?>
                                    <form method="post" action="<?= e(url('/student/teams/respond')) ?>"><?= csrf_field() ?><input type="hidden" name="invitation_id" value="<?= e($invitation['id']) ?>"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn <?= $status === 'accepted' ? 'btn-primary' : 'btn-outline' ?>" type="submit"><?= e($label) ?></button></form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?><p>No pending invitations.</p><?php endif; ?>
            </section>

        <?php elseif ($role === 'referee' && $page === 'submit-result'): ?>
            <?php if ($records): ?>
                <div class="match-list referee-submit-list">
                    <?php foreach ($records as $record): ?>
                        <article class="dashboard-panel">
                            <span class="match-status <?= $record['status'] === 'live' ? 'live' : '' ?>"><?= e(strtoupper($record['status'])) ?></span>
                            <h2><?= e($record['team_one']) ?> vs <?= e($record['team_two']) ?></h2>
                            <p><?= e($record['tournament']) ?> · <?= e($record['round_name'] ?: $record['match']) ?> · <?= $record['scheduled_at'] ? e(date('d M Y, H:i', strtotime($record['scheduled_at']))) : 'Schedule to be announced' ?></p>
                            <form method="post" action="<?= e(url('/referee/results/submit')) ?>" class="inline-form score-form">
                                <?= csrf_field() ?><input type="hidden" name="match_id" value="<?= e($record['match_id']) ?>">
                                <label><?= e($record['team_one']) ?> score<input type="number" name="team_one_score" min="0" step="0.01" required inputmode="decimal"></label>
                                <label><?= e($record['team_two']) ?> score<input type="number" name="team_two_score" min="0" step="0.01" required inputmode="decimal"></label>
                                <button class="btn btn-primary" type="submit">Submit for verification</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?><div class="empty-state"><h2>No matches are ready for a result</h2><p>Only scheduled or live matches assigned to you appear here.</p></div><?php endif; ?>

        <?php elseif ($role === 'organizer' && $page === 'results'): ?>
            <?php if ($records): ?>
                <div class="table-responsive"><table class="dashboard-table"><thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Action</th></tr></thead><tbody>
                <?php foreach ($records as $record): ?><tr><?php foreach ($columns as $key => $label): ?><td><?= e($record[$key] ?? '—') ?></td><?php endforeach; ?><td>
                    <?php if ($record['status'] === 'awaiting_verification' && $record['result_status'] === 'submitted'): ?>
                        <form method="post" action="<?= e(url('/organizer/results/verify')) ?>"><?= csrf_field() ?><input type="hidden" name="match_id" value="<?= e($record['match_id']) ?>"><button class="btn btn-primary" type="submit">Verify result</button></form>
                    <?php else: ?>No action<?php endif; ?>
                </td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php else: ?><div class="empty-state"><h2>No submitted results</h2><p>Referee submissions for your tournaments will appear here for verification.</p></div><?php endif; ?>

        <?php elseif ($role === 'organizer' && $page === 'manage-tournaments'): ?>
            <div class="dashboard-panel action-panel"><p>Create a tournament draft, then review its details and publish it when it is ready.</p><a class="btn btn-primary" href="<?= e(url('/organizer/create-tournament')) ?>">Create tournament</a></div>
            <?php if ($records): ?><div class="table-responsive"><table class="dashboard-table"><thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Action</th></tr></thead><tbody><?php foreach ($records as $record): ?><tr><?php foreach ($columns as $key => $label): ?><td><?= e($record[$key] ?? '—') ?></td><?php endforeach; ?><td><?php if ($record['status'] === 'draft'): ?><form method="post" action="<?= e(url('/organizer/tournaments/publish')) ?>"><?= csrf_field() ?><input type="hidden" name="tournament_id" value="<?= e($record['tournament_id']) ?>"><button class="btn btn-primary" type="submit">Publish and open registration</button></form><?php else: ?>No action<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><p>No tournaments created yet.</p></div><?php endif; ?>

        <?php elseif ($role === 'organizer' && $page === 'registrations'): ?>
            <?php if ($records): ?><div class="table-responsive"><table class="dashboard-table"><thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Review</th></tr></thead><tbody><?php foreach ($records as $record): ?><tr><?php foreach ($columns as $key => $label): ?><td><?= e($record[$key] ?? '—') ?></td><?php endforeach; ?><td><?php if ($record['status'] === 'pending'): ?><form method="post" action="<?= e(url('/organizer/registrations/review')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="registration_id" value="<?= e($record['registration_id']) ?>"><label class="sr-only">Review note<input type="text" name="review_note" maxlength="1000" placeholder="Optional note"></label><button class="btn btn-primary" name="decision" value="approved" type="submit">Approve</button><button class="btn btn-outline" name="decision" value="rejected" type="submit">Reject</button></form><?php else: ?>Reviewed<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><p>No registrations have been submitted.</p></div><?php endif; ?>

        <?php elseif ($page === 'profile' && $profile): ?>
            <div class="dashboard-panel"><h2>Account profile</h2>
                <dl class="profile-list"><?php foreach ($profile as $key => $value): ?><div><dt><?= e(ucwords(str_replace('_', ' ', $key))) ?></dt><dd><?= e($value ?: 'Not provided') ?></dd></div><?php endforeach; ?></dl>
                <p>Profile editing is not available yet. This view shows the information currently stored for your account.</p>
            </div>

        <?php elseif ($page === 'settings' && $profile): ?>
            <div class="dashboard-panel"><h2>Account settings</h2><p>Name: <?= e($profile['name']) ?></p><p>Email: <?= e($profile['email']) ?></p><p>Account status: <?= e($profile['status']) ?></p><p>Email verified: <?= $profile['email_verified_at'] ? e($profile['email_verified_at']) : 'No' ?></p><p>Password reset and email delivery depend on SMTP configuration.</p></div>

        <?php else: ?>
            <?php require dirname(__DIR__) . '/components/records-table.php'; ?>
        <?php endif; ?>
    </div>
</section>
