<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="auth-title">⚡ Sokan Dash</h1>
        <p class="muted">Create your account to join the space.</p>
        <form method="post" action="<?= e(url('/register')) ?>" class="stack">
            <?= csrf_field() ?>
            <label>Name
                <input type="text" name="name" required autofocus autocomplete="name">
            </label>
            <label>Email
                <input type="email" name="email" required autocomplete="email">
            </label>
            <label>Password <span class="muted">(min 8 characters)</span>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <button class="btn btn-primary">Create account</button>
        </form>
        <p class="muted center">Already have an account? <a href="<?= e(url('/login')) ?>">Log in</a></p>
    </div>
</div>
