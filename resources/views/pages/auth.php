<section class="auth-section">
    <div class="auth-card">
        <div class="auth-heading">
            <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
            <?php if ($mode === 'login'): ?>
                <h1>Welcome back</h1><p>Sign in to your Campus Clash account.</p>
            <?php elseif ($mode === 'register'): ?>
                <h1>Create account</h1><p>Join the campus competition network.</p>
            <?php elseif ($mode === 'forgot'): ?>
                <h1>Reset password</h1><p>Enter your account email to generate a secure reset link.</p>
            <?php else: ?>
                <h1>Choose a new password</h1><p>Use at least 10 characters.</p>
            <?php endif; ?>
        </div>

        <?php if ($mode === 'login'): ?>
            <form method="post" action="<?= e(url('/login')) ?>">
                <?= csrf_field() ?>
                <label>Email<input type="email" name="email" value="<?= old('email') ?>" required autocomplete="email"></label>
                <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
                <button class="btn btn-primary btn-lg" type="submit">Sign in</button>
                <div class="auth-links"><a href="<?= e(url('/forgot-password')) ?>">Forgot password?</a><a href="<?= e(url('/register')) ?>">Create account</a></div>
            </form>
            <details class="auth-resend">
                <summary>Didn't receive a verification email?</summary>
                <form method="post" action="<?= e(url('/resend-verification')) ?>">
                    <?= csrf_field() ?>
                    <label>Email<input type="email" name="email" required autocomplete="email"></label>
                    <button class="btn btn-outline" type="submit">Resend verification link</button>
                </form>
            </details>
        <?php elseif ($mode === 'register'): ?>
            <form method="post" action="<?= e(url('/register')) ?>">
                <?= csrf_field() ?>
                <label>Full name<input type="text" name="name" value="<?= old('name') ?>" required maxlength="120"></label>
                <label>Email<input type="email" name="email" value="<?= old('email') ?>" required></label>
                <label>Account type<select name="role"><option value="student">Student</option><option value="organizer">Organizer</option></select></label>
                <label>Password<input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
                <button class="btn btn-primary btn-lg" type="submit">Create account</button>
                <div class="auth-links"><span>Already registered?</span><a href="<?= e(url('/login')) ?>">Sign in</a></div>
            </form>
        <?php elseif ($mode === 'forgot'): ?>
            <form method="post" action="<?= e(url('/forgot-password')) ?>">
                <?= csrf_field() ?>
                <label>Email<input type="email" name="email" required></label>
                <button class="btn btn-primary btn-lg" type="submit">Generate reset link</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('/reset-password')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <label>New password<input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
                <button class="btn btn-primary btn-lg" type="submit">Update password</button>
            </form>
        <?php endif; ?>
    </div>
</section>

