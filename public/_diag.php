<?php
/**
 * Temporary diagnostic. Visit this in your browser, read the output, then
 * DELETE this file. It reveals the usual causes of a 500 on a shared host,
 * including a truncated/half-uploaded file (the #1 cause of a sudden 500
 * right after an upload).
 */
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Surface fatal/parse errors that would otherwise be a blank 500.
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR], true)) {
        echo "\n*** FATAL: {$e['message']}\n    in {$e['file']}:{$e['line']}\n";
        echo "\n>>> This usually means that file did not upload completely. Re-upload it.\n";
    }
});

$root = dirname(__DIR__);

echo "PHP version      : " . PHP_VERSION . "\n";
echo "pdo_sqlite ext   : " . (extension_loaded('pdo_sqlite') ? 'yes' : 'NO -- required!') . "\n";
echo "pdo drivers      : " . implode(', ', PDO::getAvailableDrivers()) . "\n";
try {
    echo "SQLite version   : " . (new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn() . "\n";
} catch (Throwable $e) {
    echo "SQLite version   : could not open sqlite (" . $e->getMessage() . ")\n";
}

$dataDir = $root . '/data';
echo "data dir writable: " . (is_writable($dataDir) ? 'yes' : 'NO -- run: chmod -R 775 data') . "\n";

// 2. Every file the app loads on every request must exist and be non-empty.
echo "\n-- required files (a size of 0 or 'MISSING' = bad upload) --\n";
$required = [
    'src/bootstrap.php', 'src/db.php', 'src/schema.sql', 'src/helpers.php',
    'src/auth.php', 'src/xp.php',
    'src/controllers/auth_controller.php',
    'src/controllers/dashboard_controller.php',
    'src/controllers/announcements_controller.php',
    'src/controllers/requests_controller.php',
    'src/controllers/leaderboard_controller.php',
    'src/controllers/activities_controller.php',
    'src/controllers/notifications_controller.php',
    'src/controllers/admin_controller.php',
    // New community features — a MISSING/0-byte line here is the bug.
    'src/controllers/chat_controller.php',
    'src/controllers/marketplace_controller.php',
    'src/controllers/reactions_controller.php',
    'src/controllers/polls_controller.php',
    'views/chat.php', 'views/marketplace/index.php', 'views/vote/index.php',
    'views/layout.php', 'views/admin/index.php',
];
foreach ($required as $rel) {
    $p = $root . '/' . $rel;
    if (!file_exists($p))      { echo sprintf("  %-45s MISSING\n", $rel); }
    elseif (filesize($p) === 0){ echo sprintf("  %-45s 0 bytes (BAD)\n", $rel); }
    else                       { echo sprintf("  %-45s %d bytes\n", $rel, filesize($p)); }
}

// 3. Actually boot the app the same way index.php does. A parse error in any
//    file below is caught and printed (with file:line) by the shutdown handler.
echo "\n-- booting the app (bootstrap + all controllers) --\n";
require $root . '/src/bootstrap.php';
foreach (glob($root . '/src/controllers/*.php') as $c) {
    require $c;
}
$n = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
echo "OK: everything loaded and the database works. Registered users: $n\n";

// 4. Confirm the schema actually created the new tables. If any show MISSING,
//    the new src/schema.sql was not uploaded (or failed to run) -- re-upload it.
echo "\n-- database tables (new features need the last 6) --\n";
$have = db()->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
$have = array_flip($have);
$expected = [
    'users', 'announcements', 'help_requests', 'xp_events',
    'special_activities', 'notifications', 'settings',
    'chat_messages', 'marketplace_listings', 'reactions',
    'polls', 'poll_options', 'poll_votes',
];
$missing = [];
foreach ($expected as $t) {
    $ok = isset($have[$t]);
    if (!$ok) { $missing[] = $t; }
    echo sprintf("  %-22s %s\n", $t, $ok ? 'ok' : 'MISSING');
}
if ($missing) {
    echo "\n>>> Missing tables: " . implode(', ', $missing) . "\n";
    echo ">>> Re-upload src/schema.sql (it recreates missing tables automatically).\n";
}

echo "\nAll good. Delete this file (_diag.php) and load the site normally.\n";
