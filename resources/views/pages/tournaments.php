<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">TOURNAMENT DIRECTORY</span>
        <h1>Discover tournaments</h1>
        <p>Search verified college sports and esports events.</p>
    </div>
</section>
<section class="section container">
    <form class="filter-bar" action="<?= e(url('/tournaments')) ?>" method="get">
        <label><span>Search</span><input type="search" name="q" value="<?= e($filters['search']) ?>" placeholder="Tournament name"></label>
        <label><span>Sport</span><input type="text" name="sport" value="<?= e($filters['sport']) ?>" placeholder="Sport slug"></label>
        <label><span>City</span><input type="text" name="city" value="<?= e($filters['city']) ?>" placeholder="City"></label>
        <label><span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (['published', 'registration_open', 'upcoming', 'live'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $status))) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        <a class="btn btn-outline" href="<?= e(url('/tournaments')) ?>">Reset</a>
    </form>

    <?php if ($error): ?>
        <div class="alert-box"><?= e($error) ?></div>
    <?php elseif ($tournaments): ?>
        <div class="card-grid">
            <?php foreach ($tournaments as $tournament): ?>
                <article class="tournament-card">
                    <div class="card-cover"><span class="status-pill"><?= e(str_replace('_', ' ', $tournament['status'])) ?></span><i class="bi bi-trophy-fill"></i></div>
                    <div class="card-body">
                        <span class="card-sport"><?= e($tournament['sport_name']) ?></span>
                        <h3><?= e($tournament['name']) ?></h3>
                        <div class="card-meta"><span><i class="bi bi-calendar3"></i> <?= e(date('d M Y', strtotime($tournament['start_date']))) ?></span></div>
                        <a href="<?= e(url('/tournament-details?slug=' . rawurlencode($tournament['slug']))) ?>">View tournament <i class="bi bi-arrow-right"></i></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><i class="bi bi-search"></i><h3>No tournaments match these filters</h3><p>Try removing one or more filters.</p></div>
    <?php endif; ?>
</section>

