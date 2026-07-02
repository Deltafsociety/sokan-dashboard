<?php
declare(strict_types=1);

function show_leaderboard(): void
{
    require_login();
    $rows = db()->query(
        'SELECT u.id, u.name, u.role, COALESCE(SUM(x.amount), 0) AS xp,
                COUNT(DISTINCT x.request_id) AS helps
         FROM users u
         LEFT JOIN xp_events x ON x.user_id = u.id
         GROUP BY u.id
         ORDER BY xp DESC, u.name ASC'
    )->fetchAll();

    view('leaderboard', ['rows' => $rows, 'meId' => (int) current_user()['id']], 'Leaderboard');
}
