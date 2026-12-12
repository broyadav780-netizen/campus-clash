<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">CAMPUS CLASH</span>
        <h1><?= e($title) ?></h1>
        <p><?= e($lead) ?></p>
    </div>
</section>
<section class="section container">
    <?php if ($page === 'contact'): ?>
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

