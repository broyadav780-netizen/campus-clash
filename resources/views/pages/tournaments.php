<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">TOURNAMENT DIRECTORY</span>
        <h1>Discover tournaments</h1>
        <p>Browse published competitions and filter by sport, location, format, dates, and entry cost.</p>
    </div>
</section>
<section class="section container">
    <form class="filter-bar" action="<?= e(url('/tournaments')) ?>" method="get">
        <label><span>Search</span><input type="search" name="q" value="<?= e($filters['search']) ?>" placeholder="Tournament, sport, venue" maxlength="120"></label>
        <label><span>Sport</span>
            <select name="sport"><option value="">Any sport</option><?php foreach ($sports as $sport): ?><option value="<?= e($sport['slug']) ?>" <?= $filters['sport'] === $sport['slug'] ? 'selected' : '' ?>><?= e($sport['name']) ?></option><?php endforeach; ?></select>
        </label>
        <label><span>Category</span><select name="category"><option value="">Sports and esports</option><option value="sports" <?= $filters['category'] === 'sports' ? 'selected' : '' ?>>Sports</option><option value="esports" <?= $filters['category'] === 'esports' ? 'selected' : '' ?>>Esports</option></select></label>
        <label><span>City</span><input type="text" name="city" value="<?= e($filters['city']) ?>" placeholder="City" maxlength="100"></label>
        <label><span>State</span><input type="text" name="state" value="<?= e($filters['state']) ?>" placeholder="State" maxlength="100"></label>
        <label><span>Participating college</span><select name="college"><option value="">Any college</option><?php foreach ($colleges as $college): ?><option value="<?= e($college['slug']) ?>" <?= $filters['college'] === $college['slug'] ? 'selected' : '' ?>><?= e($college['name']) ?></option><?php endforeach; ?></select></label>
        <label><span>From</span><input type="date" name="date_from" value="<?= e($filters['date_from']) ?>"></label>
        <label><span>To</span><input type="date" name="date_to" value="<?= e($filters['date_to']) ?>"></label>
        <label><span>Minimum fee (₹)</span><input type="number" min="0" step="0.01" name="fee_min" value="<?= e($filters['fee_min']) ?>"></label>
        <label><span>Maximum fee (₹)</span><input type="number" min="0" step="0.01" name="fee_max" value="<?= e($filters['fee_max']) ?>"></label>
        <label><span>Entry type</span><select name="participant_type"><option value="">Individual or team</option><option value="individual" <?= $filters['participant_type'] === 'individual' ? 'selected' : '' ?>>Individual</option><option value="team" <?= $filters['participant_type'] === 'team' ? 'selected' : '' ?>>Team</option></select></label>
        <label><span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (['published', 'registration_open', 'registration_closed', 'upcoming', 'live', 'completed'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $status))) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><span>Sort by</span><select name="sort"><option value="start_date" <?= $filters['sort'] === 'start_date' ? 'selected' : '' ?>>Start date</option><option value="registration_deadline" <?= $filters['sort'] === 'registration_deadline' ? 'selected' : '' ?>>Deadline</option><option value="registration_fee" <?= $filters['sort'] === 'registration_fee' ? 'selected' : '' ?>>Entry fee</option><option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name</option></select></label>
        <label><span>Order</span><select name="direction"><option value="asc" <?= $filters['direction'] === 'ASC' ? 'selected' : '' ?>>Ascending</option><option value="desc" <?= $filters['direction'] === 'DESC' ? 'selected' : '' ?>>Descending</option></select></label>
        <button class="btn btn-primary" type="submit">Apply filters</button>
        <a class="btn btn-outline" href="<?= e(url('/tournaments')) ?>">Reset</a>
    </form>

    <p class="directory-summary" aria-live="polite"><?= e(number_format($total)) ?> tournaments found</p>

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
                        <div class="card-meta">
                            <span><i class="bi bi-calendar3"></i> <?= e(date('d M Y', strtotime($tournament['start_date']))) ?> – <?= e(date('d M Y', strtotime($tournament['end_date']))) ?></span>
                            <span><i class="bi bi-geo-alt"></i> <?= e(implode(', ', array_filter([$tournament['city'], $tournament['state']]))) ?: e($tournament['venue'] ?: 'Venue to be announced') ?></span>
                            <span><i class="bi bi-people"></i> <?= e(ucfirst($tournament['participant_type'])) ?> · <?= $tournament['registration_fee'] > 0 ? '₹' . e(number_format((float) $tournament['registration_fee'], 2)) : 'Free' ?></span>
                            <span><i class="bi bi-hourglass-split"></i> Deadline <?= e(date('d M Y', strtotime($tournament['registration_deadline']))) ?></span>
                        </div>
                        <a href="<?= e(url('/tournament-details?slug=' . rawurlencode($tournament['slug']))) ?>">View tournament <i class="bi bi-arrow-right"></i></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><i class="bi bi-search"></i><h3>No tournaments match these filters</h3><p>Try removing one or more filters.</p></div>
    <?php endif; ?>

    <?php $lastPage = (int) ceil($total / $perPage); ?>
    <?php if ($lastPage > 1): ?>
        <?php $query = $_GET; ?>
        <nav class="pagination-nav" aria-label="Tournament pages">
            <?php if ($page > 1): ?><?php $query['page'] = $page - 1; ?><a class="btn btn-outline" href="<?= e(url('/tournaments?' . http_build_query($query))) ?>" rel="prev">Previous</a><?php endif; ?>
            <span>Page <?= e($page) ?> of <?= e($lastPage) ?></span>
            <?php if ($page < $lastPage): ?><?php $query['page'] = $page + 1; ?><a class="btn btn-outline" href="<?= e(url('/tournaments?' . http_build_query($query))) ?>" rel="next">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

