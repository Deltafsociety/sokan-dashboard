<?php
declare(strict_types=1);

function show_dashboard(): void
{
    require_login();
    $user = current_user();
    $uid  = (int) $user['id'];

    $totalXp = user_total_xp($uid);
    $level   = xp_level($totalXp);
    $toNext  = xp_to_next_level($totalXp);

    // Rank = number of users with strictly more XP, + 1.
    $rankStmt = db()->prepare(
        'SELECT COUNT(*) + 1 FROM (
             SELECT u.id, COALESCE(SUM(x.amount), 0) AS xp
             FROM users u LEFT JOIN xp_events x ON x.user_id = u.id
             GROUP BY u.id
             HAVING xp > ?
         )'
    );
    $rankStmt->execute([$totalXp]);
    $rank = (int) $rankStmt->fetchColumn();

    // Your open/claimed requests.
    $myReq = db()->prepare(
        "SELECT * FROM help_requests
         WHERE requester_id = ? AND status IN ('open','claimed')
         ORDER BY created_at DESC"
    );
    $myReq->execute([$uid]);
    $myRequests = $myReq->fetchAll();

    // Requests you're helping with.
    $helping = db()->prepare(
        "SELECT hr.*, u.name AS requester_name FROM help_requests hr
         JOIN users u ON u.id = hr.requester_id
         WHERE hr.helper_id = ? AND hr.status = 'claimed'
         ORDER BY hr.created_at DESC"
    );
    $helping->execute([$uid]);
    $helpingRequests = $helping->fetchAll();

    $announcements = db()->query(
        'SELECT a.*, u.name AS author FROM announcements a
         JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC LIMIT 5'
    )->fetchAll();

    // Newest marketplace listings.
    $listings = db()->query(
        'SELECT l.id, l.title, l.price_min, l.price_max, u.name AS author
         FROM marketplace_listings l
         JOIN users u ON u.id = l.user_id
         ORDER BY l.id DESC LIMIT 5'
    )->fetchAll();

    // Recent polls with their vote totals and whether this user has voted.
    $pollStmt = db()->prepare(
        'SELECT p.id, p.question,
                (SELECT COUNT(*) FROM poll_votes v WHERE v.poll_id = p.id) AS total,
                (SELECT COUNT(*) FROM poll_votes v WHERE v.poll_id = p.id AND v.user_id = ?) AS voted
         FROM polls p
         ORDER BY p.id DESC LIMIT 5'
    );
    $pollStmt->execute([$uid]);
    $polls = $pollStmt->fetchAll();

    view('dashboard', compact(
        'user', 'totalXp', 'level', 'toNext', 'rank',
        'myRequests', 'helpingRequests', 'announcements', 'listings', 'polls'
    ), 'Dashboard');
}
