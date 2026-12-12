<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">TOURNAMENT DETAILS</span>
        <h1><?= e($tournament['name'] ?? 'Tournament') ?></h1>
    </div>
</section>
<section class="section container">
    <?php if ($error): ?>
        <div class="alert-box"><?= e($error) ?></div>
    <?php elseif (!$tournament): ?>
        <div class="empty-state"><i class="bi bi-exclamation-circle"></i><h3>Tournament not found</h3></div>
    <?php else: ?>
        <div class="details-grid">
            <article class="details-panel">
                <span class="status-pill"><?= e(str_replace('_', ' ', $tournament['status'])) ?></span>
                <h2><?= e($tournament['name']) ?></h2>
                <p><?= e($tournament['description'] ?: 'No description has been provided.') ?></p>
                <div class="detail-list">
                    <span><i class="bi bi-controller"></i><strong>Sport</strong><?= e($tournament['sport_name']) ?></span>
                    <span><i class="bi bi-calendar3"></i><strong>Dates</strong><?= e($tournament['start_date']) ?> – <?= e($tournament['end_date']) ?></span>
                    <span><i class="bi bi-geo-alt"></i><strong>Venue</strong><?= e($tournament['venue'] ?: 'To be announced') ?></span>
                    <span><i class="bi bi-person-badge"></i><strong>Organizer</strong><?= e($tournament['organizer_name']) ?></span>
                </div>
            </article>
            <aside class="registration-panel">
                <h2>Registration</h2>
                <strong class="fee"><?= (float) $tournament['registration_fee'] === 0 ? 'Free' : '₹' . e(number_format((float) $tournament['registration_fee'], 2)) ?></strong>
                <p>Deadline: <?= e($tournament['registration_deadline']) ?></p>
                <?php if (current_user()): ?>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('/student/my-events')) ?>">Manage registration</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('/register')) ?>">Join Campus Clash</a>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</section>

