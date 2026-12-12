<?php
$appName = env('APP_NAME', 'Campus Clash');
$user = current_user();
$flashes = get_flashes();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Campus Clash connects Indian colleges for verified sports and esports tournaments.">
    <title><?= e($title ?? $appName) ?> | <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= e(url('/assets/css/styles.css')) ?>" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <nav class="container navbar" aria-label="Main navigation">
            <a class="brand" href="<?= e(url('/')) ?>">
                <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
                <span>CAMPUS <strong>CLASH</strong></span>
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-menu">
                <i class="bi bi-list"></i><span class="visually-hidden">Toggle navigation</span>
            </button>
            <div class="nav-menu" id="main-menu">
                <a href="<?= e(url('/tournaments')) ?>">Tournaments</a>
                <a href="<?= e(url('/sports')) ?>">Sports</a>
                <a href="<?= e(url('/esports')) ?>">Esports</a>
                <a href="<?= e(url('/leaderboard')) ?>">Leaderboard</a>
                <a href="<?= e(url('/live-matches')) ?>">Live</a>
                <?php if ($user): ?>
                    <?php $role = $user['roles'][0] ?? 'student'; ?>
                    <a class="btn btn-outline" href="<?= e(url('/' . $role . '/dashboard')) ?>">Dashboard</a>
                    <form class="nav-logout" method="post" action="<?= e(url('/logout')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit">Sign out</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline" href="<?= e(url('/login')) ?>">Sign in</a>
                    <a class="btn btn-primary" href="<?= e(url('/register')) ?>">Join Campus Clash</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <?php foreach ($flashes as $flash): ?>
        <div class="container flash flash-<?= e($flash['type']) ?>" role="status">
            <?= e($flash['message']) ?>
        </div>
    <?php endforeach; ?>

    <main>
        <?php require $templatePath; ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <a class="brand" href="<?= e(url('/')) ?>">
                    <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
                    <span>CAMPUS <strong>CLASH</strong></span>
                </a>
                <p>India's verified college sports and esports tournament network.</p>
            </div>
            <div>
                <h2>Platform</h2>
                <a href="<?= e(url('/tournaments')) ?>">Tournaments</a>
                <a href="<?= e(url('/live-matches')) ?>">Live matches</a>
                <a href="<?= e(url('/leaderboard')) ?>">Leaderboard</a>
            </div>
            <div>
                <h2>Company</h2>
                <a href="<?= e(url('/about')) ?>">About</a>
                <a href="<?= e(url('/contact')) ?>">Contact</a>
                <a href="<?= e(url('/privacy-policy')) ?>">Privacy</a>
                <a href="<?= e(url('/terms')) ?>">Terms</a>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> Campus Clash.</span>
            <span>Built for college competition.</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>

