<section class="hero">
    <div class="hero-glow"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><i class="bi bi-stars"></i> THE CAMPUS ARENA</span>
            <h1>Your campus.<br><span>Your game.</span><br>Your glory.</h1>
            <p>Discover verified college tournaments, build your team and compete with players across India.</p>
            <form class="hero-search" action="<?= e(url('/tournaments')) ?>" method="get">
                <i class="bi bi-search"></i>
                <input type="search" name="q" placeholder="Search tournaments, sports or colleges">
                <button type="submit">Explore</button>
            </form>
            <div class="hero-trust">
                <span><i class="bi bi-shield-check"></i> Verified organizers</span>
                <span><i class="bi bi-trophy"></i> Official results</span>
            </div>
        </div>
        <div class="hero-panel" aria-label="Official match centre">
            <?php if (!empty($matches)): ?>
                <?php $featuredMatch = $matches[0]; ?>
                <div class="live-chip <?= $featuredMatch['status'] === 'live' ? 'is-live' : 'is-upcoming' ?>">
                    <span></span> <?= $featuredMatch['status'] === 'live' ? 'LIVE MATCH' : 'UPCOMING MATCH' ?>
                </div>
                <div class="scoreboard">
                    <div class="team">
                        <span class="team-logo" aria-hidden="true"><i class="bi bi-shield-fill"></i></span>
                        <strong><?= e($featuredMatch['team_one']) ?></strong>
                    </div>
                    <div class="score">
                        <small><?= e(strtoupper($featuredMatch['status'])) ?></small>
                        <strong>VS</strong>
                    </div>
                    <div class="team">
                        <span class="team-logo alt" aria-hidden="true"><i class="bi bi-shield-fill"></i></span>
                        <strong><?= e($featuredMatch['team_two']) ?></strong>
                    </div>
                </div>
                <div class="match-meta">
                    <span><i class="bi bi-geo-alt"></i> <?= e($featuredMatch['venue'] ?: 'Venue to be announced') ?></span>
                    <span><i class="bi bi-clock"></i> <?= e(date('d M · H:i', strtotime($featuredMatch['scheduled_at']))) ?></span>
                </div>
            <?php else: ?>
                <div class="live-chip is-empty">MATCH CENTRE</div>
                <div class="hero-match-empty">
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <h2>No official match is live</h2>
                    <p>Published scores and schedules will appear here when organizers add them.</p>
                    <a href="<?= e(url('/live-matches')) ?>">Open match centre <i class="bi bi-arrow-right"></i></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($error): ?>
    <section class="container">
        <div class="alert-box"><strong>Database unavailable.</strong> <?= e($error) ?></div>
    </section>
<?php endif; ?>

<section class="section container">
    <div class="section-heading">
        <div>
            <span class="eyebrow">DISCOVER</span>
            <h2>Featured tournaments</h2>
        </div>
        <a href="<?= e(url('/tournaments')) ?>">View all <i class="bi bi-arrow-up-right"></i></a>
    </div>
    <?php if ($tournaments): ?>
        <div class="card-grid">
            <?php foreach ($tournaments as $tournament): ?>
                <article class="tournament-card">
                    <div class="card-cover">
                        <span class="status-pill"><?= e(str_replace('_', ' ', $tournament['status'])) ?></span>
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div class="card-body">
                        <span class="card-sport"><?= e($tournament['sport_name']) ?></span>
                        <h3><?= e($tournament['name']) ?></h3>
                        <div class="card-meta">
                            <span><i class="bi bi-calendar3"></i> <?= e(date('d M Y', strtotime($tournament['start_date']))) ?></span>
                            <span><i class="bi bi-geo-alt"></i> <?= e($tournament['venue'] ?: 'Venue TBD') ?></span>
                        </div>
                        <a href="<?= e(url('/tournament-details?slug=' . rawurlencode($tournament['slug']))) ?>">
                            View tournament <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-trophy"></i>
            <h3>No tournaments published yet</h3>
            <p>Verified organizers can create and publish tournaments from their dashboard.</p>
        </div>
    <?php endif; ?>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-heading">
            <div><span class="eyebrow">CATEGORIES</span><h2>Choose your arena</h2></div>
        </div>
        <?php if ($sports): ?>
            <div class="category-grid">
                <?php foreach ($sports as $sport): ?>
                    <a href="<?= e(url('/tournaments?sport=' . rawurlencode($sport['slug']))) ?>" class="category-card">
                        <i class="bi <?= $sport['category'] === 'esports' ? 'bi-controller' : 'bi-dribbble' ?>"></i>
                        <span><?= e($sport['name']) ?></span>
                        <small><?= e(ucfirst($sport['category'])) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state compact"><p>Sports and esports categories will appear after the database is seeded.</p></div>
        <?php endif; ?>
    </div>
</section>

<section class="section container">
    <div class="section-heading">
        <div><span class="eyebrow">MATCH CENTRE</span><h2>Upcoming & live matches</h2></div>
        <a href="<?= e(url('/live-matches')) ?>">Open match centre <i class="bi bi-arrow-up-right"></i></a>
    </div>
    <?php if ($matches): ?>
        <div class="match-list">
            <?php foreach ($matches as $match): ?>
                <article class="match-row">
                    <div class="match-status <?= $match['status'] === 'live' ? 'live' : '' ?>">
                        <?= e(strtoupper($match['status'])) ?>
                    </div>
                    <div class="match-team"><?= e($match['team_one']) ?></div>
                    <div class="match-vs">VS</div>
                    <div class="match-team"><?= e($match['team_two']) ?></div>
                    <div class="match-time"><?= e(date('d M · H:i', strtotime($match['scheduled_at']))) ?></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state compact"><p>No official match schedule has been published.</p></div>
    <?php endif; ?>
</section>

<section class="section section-alt">
    <div class="container how-grid">
        <div>
            <span class="eyebrow">HOW IT WORKS</span>
            <h2>One platform.<br>Every campus moment.</h2>
            <p>Campus Clash handles discovery, registration, team management, fixtures, scores and achievements in one verified workflow.</p>
        </div>
        <div class="steps">
            <div><span>01</span><h3>Discover</h3><p>Search verified tournaments by sport, college, city and date.</p></div>
            <div><span>02</span><h3>Register</h3><p>Create your profile, join a team and submit a complete entry.</p></div>
            <div><span>03</span><h3>Compete</h3><p>Follow fixtures, official scores and tournament standings.</p></div>
            <div><span>04</span><h3>Celebrate</h3><p>Track achievements and verified certificates.</p></div>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container cta">
        <div><span class="eyebrow">READY?</span><h2>Make your campus unforgettable.</h2></div>
        <a class="btn btn-primary btn-lg" href="<?= e(url('/register')) ?>">Create free account <i class="bi bi-arrow-right"></i></a>
    </div>
</section>

