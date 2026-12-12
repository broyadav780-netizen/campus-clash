<?php
$canRegister = $tournament !== null
    && $tournament['status'] === 'registration_open'
    && strtotime((string) $tournament['registration_deadline']) > time();
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">TOURNAMENT DETAILS</span>
        <h1><?= e($tournament['name'] ?? 'Tournament') ?></h1>
        <?php if ($tournament): ?><p><?= e($tournament['sport_name']) ?> · <?= e(ucwords(str_replace('_', ' ', $tournament['status']))) ?></p><?php endif; ?>
    </div>
</section>
<section class="section container">
    <?php if ($error): ?>
        <div class="alert-box" role="alert"><?= e($error) ?></div>
    <?php elseif (!$tournament): ?>
        <div class="empty-state"><i class="bi bi-exclamation-circle"></i><h3>Tournament not found</h3></div>
    <?php else: ?>
        <div class="details-grid">
            <article class="details-panel">
                <?php if ($tournament['banner_path']): ?><img class="tournament-banner" src="<?= e(url('/uploads/' . ltrim($tournament['banner_path'], '/'))) ?>" alt="<?= e($tournament['name']) ?> tournament banner" loading="lazy"><?php endif; ?>
                <span class="status-pill"><?= e(str_replace('_', ' ', $tournament['status'])) ?></span>
                <h2><?= e($tournament['name']) ?></h2>
                <p><?= e($tournament['description'] ?: 'No description has been provided.') ?></p>
                <div class="detail-list">
                    <span><i class="bi bi-controller"></i><strong>Sport</strong><?= e($tournament['sport_name']) ?> · <?= e(ucfirst($tournament['sport_category'])) ?></span>
                    <span><i class="bi bi-calendar3"></i><strong>Dates</strong><?= e(date('d M Y', strtotime($tournament['start_date']))) ?> – <?= e(date('d M Y', strtotime($tournament['end_date']))) ?></span>
                    <span><i class="bi bi-hourglass-split"></i><strong>Registration deadline</strong><?= e(date('d M Y, H:i', strtotime($tournament['registration_deadline']))) ?> IST</span>
                    <span><i class="bi bi-geo-alt"></i><strong>Venue</strong><?= e($tournament['venue'] ?: 'To be announced') ?><?= $tournament['city'] ? ', ' . e($tournament['city']) : '' ?><?= $tournament['state'] ? ', ' . e($tournament['state']) : '' ?></span>
                    <span><i class="bi bi-person-badge"></i><strong>Organizer</strong><?= e($tournament['organizer_name']) ?><?php if ($tournament['organizer_verified']): ?> <span class="verified-label"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?></span>
                    <span><i class="bi bi-people"></i><strong>Entry</strong><?= e(ucfirst($tournament['participant_type'])) ?> · limit <?= e($tournament['max_teams'] ?: $tournament['max_participants']) ?> <?= $tournament['participant_type'] === 'team' && $tournament['max_teams'] ? 'teams' : 'participants' ?><?= $tournament['participant_type'] === 'team' && $tournament['roster_limit'] ? ' · ' . e($tournament['roster_limit']) . ' players per team' : '' ?></span>
                    <span><i class="bi bi-diagram-3"></i><strong>Format</strong><?= e(ucwords(str_replace('_', ' ', $tournament['format']))) ?></span>
                    <?php if ($tournament['prize_info']): ?><span><i class="bi bi-trophy"></i><strong>Prize</strong><?= e($tournament['prize_info']) ?></span><?php endif; ?>
                </div>
                <?php if ($rules): ?>
                    <div class="tournament-rules"><h3>Rules and eligibility</h3><?php foreach ($rules as $rule): ?><section><h4><?= e($rule['title']) ?></h4><p><?= nl2br(e($rule['content'])) ?></p></section><?php endforeach; ?></div>
                <?php else: ?>
                    <div class="tournament-rules"><h3>Rules and eligibility</h3><p>The organizer has not published tournament rules yet.</p></div>
                <?php endif; ?>
            </article>
            <aside class="registration-panel">
                <h2>Registration</h2>
                <strong class="fee"><?= (float) $tournament['registration_fee'] === 0.0 ? 'Free' : '₹' . e(number_format((float) $tournament['registration_fee'], 2)) ?></strong>
                <?php if ($tournament['registration_fee'] > 0): ?><p>Payment is not collected online here. Any fee remains pending until payment handling is configured and verified.</p><?php endif; ?>
                <?php if ($registration): ?>
                    <p>Your entry is <strong><?= e(ucwords(str_replace('_', ' ', $registration['status']))) ?></strong>.</p>
                    <p>Payment: <?= e(ucwords(str_replace('_', ' ', $registration['payment_status']))) ?></p>
                <?php elseif ($canRegister && current_user() && has_role('student')): ?>
                    <form method="post" action="<?= e(url('/tournament/register')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tournament_id" value="<?= e($tournament['id']) ?>">
                        <?php if ($tournament['participant_type'] === 'team'): ?>
                            <label for="registration-team">Your team</label>
                            <select id="registration-team" name="team_id" required>
                                <option value="">Choose a team</option>
                                <?php foreach ($teams as $team): ?><option value="<?= e($team['id']) ?>"><?= e($team['name']) ?> · <?= e($team['roster_size']) ?> members</option><?php endforeach; ?>
                            </select>
                            <?php if (!$teams): ?><p>Create and roster an eligible team before registering.</p><?php endif; ?>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-lg" type="submit" <?= $tournament['participant_type'] === 'team' && !$teams ? 'disabled' : '' ?>>Submit registration</button>
                    </form>
                <?php elseif (!$canRegister): ?>
                    <p>Registration is not currently open.</p>
                <?php elseif (!current_user()): ?>
                    <p>Sign in with a student account to register.</p>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('/login')) ?>">Sign in</a>
                <?php else: ?>
                    <p>Only student accounts can register for tournaments.</p>
                <?php endif; ?>
            </aside>
        </div>
        <section class="section tournament-schedule" aria-labelledby="schedule-title">
            <div class="section-heading"><div><span class="eyebrow">FIXTURES & RESULTS</span><h2 id="schedule-title">Tournament schedule</h2></div></div>
            <?php if ($matches): ?>
                <div class="match-list">
                    <?php foreach ($matches as $match): ?>
                        <article class="match-row">
                            <div class="match-status <?= $match['status'] === 'live' ? 'live' : '' ?>"><?= e(strtoupper($match['status'])) ?></div>
                            <div class="match-team"><?= e($match['team_one']) ?></div>
                            <div class="match-vs"><?php if ($match['team_one_score'] !== null && $match['team_two_score'] !== null): ?><?= e($match['team_one_score']) ?> : <?= e($match['team_two_score']) ?><?php else: ?>VS<?php endif; ?></div>
                            <div class="match-team"><?= e($match['team_two']) ?></div>
                            <div class="match-time"><?= e($match['round_name'] ?: $match['name']) ?><br><?= $match['scheduled_at'] ? e(date('d M · H:i', strtotime($match['scheduled_at']))) : 'Schedule to be announced' ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact"><p>No fixtures have been published for this tournament.</p></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</section>
