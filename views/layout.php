<?php /** @var string $content  @var string|null $title */ ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= isset($title) ? e($title) . ' · ' : '' ?>Sokan Dash</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<?php $me = current_user(); ?>
<?php if ($me): ?>
    <?php
        // Current route path (base-path aware) for active-nav highlighting.
        $curUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $curBase = base_path();
        if ($curBase !== '' && strpos($curUri, $curBase) === 0) {
            $curUri = substr($curUri, strlen($curBase));
        }
        $cur = '/' . trim($curUri, '/');
        $navlink = function (string $path, string $label) use ($cur) {
            $active = $cur === $path;
            printf(
                '<a href="%s"%s>%s</a>',
                e(url($path)),
                $active ? ' class="active" aria-current="page"' : '',
                e($label)
            );
        };
    ?>
    <header class="topbar" id="topbar">
        <a class="brand" href="<?= e(url('/')) ?>">⚡ Sokan Dash</a>
        <button class="nav-toggle" id="nav-toggle" aria-label="Toggle menu"
                aria-controls="topbar-menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <div class="topbar-menu" id="topbar-menu">
            <nav class="nav">
                <?php
                    $navlink('/', 'Dashboard');
                    $navlink('/requests', 'Requests');
                    $navlink('/marketplace', 'Marketplace');
                    $navlink('/chat', 'Chat');
                    $navlink('/vote', 'Vote');
                    $navlink('/announcements', 'Soot');
                    $navlink('/leaderboard', 'Leaderboard');
                    $navlink('/admin/activities', 'Broadcast');
                    if (is_admin()) {
                        $navlink('/admin', 'Admin');
                    }
                ?>
            </nav>
            <div class="topbar-right">
                <span class="whoami"><?= e($me['name']) ?><?php if (is_admin()): ?> <span class="badge-admin">admin</span><?php endif; ?></span>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm">Log out</button>
                </form>
            </div>
        </div>
    </header>
<?php endif; ?>

<main class="container">
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<?php if ($me): ?>
    <!-- Notification popups mount here; app.js polls and fills it. -->
    <div id="notif-stack" aria-live="polite"></div>
    <script>
        window.SOKAN = {
            pollUrl: <?= json_encode(url('/notifications/poll')) ?>,
            respondUrl: <?= json_encode(url('/notifications/respond')) ?>,
            chatPollUrl: <?= json_encode(url('/chat/poll')) ?>,
            chatPostUrl: <?= json_encode(url('/chat')) ?>,
            reactUrl: <?= json_encode(url('/react')) ?>,
            csrf: <?= json_encode(csrf_token()) ?>
        };
    </script>
    <script src="<?= e(url('/assets/js/app.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
