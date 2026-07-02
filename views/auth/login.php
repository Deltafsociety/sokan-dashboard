<div class="auth-wrap">
    <div class="card auth-card">
        <h1 class="auth-title">⚡ Sokan Dash</h1>
        <p class="muted">Welcome back.</p>
        <form method="post" action="<?= e(url('/login')) ?>" class="stack">
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" required autofocus autocomplete="email">
            </label>
            <label>Password
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-primary">Log in</button>
        </form>
        <p class="muted center">New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
    </div>
</div>
