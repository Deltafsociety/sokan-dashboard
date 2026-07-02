<?php
declare(strict_types=1);

function show_announcements(): void
{
    require_login();
    $announcements = db()->query(
        'SELECT a.*, u.name AS author FROM announcements a
         JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC'
    )->fetchAll();

    // Attach like/dislike counts + this user's own reaction to each item.
    $uid  = (int) current_user()['id'];
    $rmap = reaction_map('announcement', array_map(static fn($a) => (int) $a['id'], $announcements), $uid);
    foreach ($announcements as &$a) {
        $r = $rmap[(int) $a['id']] ?? ['likes' => 0, 'dislikes' => 0, 'mine' => 0];
        $a['likes']    = $r['likes'];
        $a['dislikes'] = $r['dislikes'];
        $a['mine']     = $r['mine'];
    }
    unset($a);

    view('announcements/index', compact('announcements'), 'Soot');
}

function create_announcement(): void
{
    require_login();
    csrf_verify();

    $title = post('title');
    $body  = post('body');
    if ($title === '' || $body === '') {
        flash('Title and body are required.', 'error');
        redirect(url('/announcements'));
    }

    $stmt = db()->prepare(
        'INSERT INTO announcements (user_id, title, body) VALUES (?, ?, ?)'
    );
    $stmt->execute([(int) current_user()['id'], $title, $body]);

    flash('Posted to Soot.');
    redirect(url('/announcements'));
}
