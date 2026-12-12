<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">CAMPUS CLASH</span>
        <h1><?= e($title) ?></h1>
        <p><?= e($lead) ?></p>
    </div>
</section>
<section class="section container">
    <?php if ($page === 'live-matches'): ?>
        <?php if ($error): ?>
            <div class="alert-box" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <div class="match-list" data-live-matches="<?= e(url('/api/live-matches')) ?>" aria-live="polite" aria-busy="false">
            <?php foreach ($matches as $match): ?>
                <article class="match-row" data-match-id="<?= e($match['id']) ?>">
                    <div class="match-status <?= $match['status'] === 'live' ? 'live' : '' ?>"><?= e(strtoupper($match['status'])) ?></div>
                    <div class="match-team"><?= e($match['team_one']) ?></div>
                    <div class="match-vs">
                        <?php if ($match['team_one_score'] !== null && $match['team_two_score'] !== null): ?>
                            <?= e($match['team_one_score']) ?> : <?= e($match['team_two_score']) ?>
                        <?php else: ?>VS<?php endif; ?>
                    </div>
                    <div class="match-team"><?= e($match['team_two']) ?></div>
                    <div class="match-time">
                        <strong><?= e($match['tournament_name']) ?></strong><br>
                        <?= $match['scheduled_at'] ? e(date('d M · H:i', strtotime($match['scheduled_at']))) : 'Schedule to be announced' ?>
                        <?php if ($match['status'] === 'completed' && $match['team_one_score'] === null): ?><br><span>Result awaiting official verification</span><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$matches && !$error): ?>
                <div class="empty-state" data-empty-state><i class="bi bi-clock-history"></i><h2>No published matches</h2><p>Verified tournament schedules will appear here when organizers publish them.</p></div>
            <?php endif; ?>
        </div>
        <noscript><p>Match updates refresh when JavaScript is enabled.</p></noscript>
    <?php elseif ($page === 'contact'): ?>
        <div class="content-grid">
            <article class="content-card"><h2>Get in touch</h2><p>Use the official contact address configured by the deployment administrator.</p></article>
            <article class="content-card"><h2>Organizer support</h2><p>Verify your organization before publishing tournaments.</p></article>
        </div>
    <?php elseif ($page === 'privacy-policy'): ?>
        <article class="prose"><h2>Privacy</h2><p>Campus Clash stores account, profile, registration and audit information required to operate tournament services. Passwords are hashed and sensitive configuration is kept outside the public directory.</p></article>
    <?php elseif ($page === 'terms'): ?>
        <article class="prose"><h2>Terms of use</h2><p>Users must provide accurate information and follow organizer rules. Unauthorized score changes, account abuse and fraudulent registration are prohibited.</p></article>
    <?php else: ?>
        <div class="content-grid">
            <article class="content-card"><h2>Verified competition</h2><p>Campus Clash separates verified organizers, participants and official match reporting.</p></article>
            <article class="content-card"><h2>Built for Indian campuses</h2><p>Search by sport, college, city, state, date and tournament status.</p></article>
            <article class="content-card"><h2>Transparent records</h2><p>Match events, standings and certificates are stored as auditable database records.</p></article>
        </div>
    <?php endif; ?>
</section>

