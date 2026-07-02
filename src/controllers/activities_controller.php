<?php
declare(strict_types=1);

/** Broadcast page: anyone logged in can create activities + see response tallies. */
function show_activities_admin(): void
{
    require_login();

    $activities = db()->query(
        "SELECT sa.*, u.name AS creator,
            (SELECT COUNT(*) FROM notifications n WHERE n.activity_id = sa.id AND n.response = 'accepted') AS accepted,
            (SELECT COUNT(*) FROM notifications n WHERE n.activity_id = sa.id AND n.response = 'declined') AS declined,
            (SELECT COUNT(*) FROM notifications n WHERE n.activity_id = sa.id AND n.response = 'pending')  AS pending
         FROM special_activities sa
         JOIN users u ON u.id = sa.creator_id
         ORDER BY sa.created_at DESC"
    )->fetchAll();

    view('admin/activities', ['activities' => $activities], 'Special activities');
}

/** Create a special activity and fan out a notification to every user. */
function create_activity(): void
{
    require_login();
    csrf_verify();

    $kind    = post('kind');
    $title   = post('title');
    $message = post('message');

    $allowed = ['tea', 'lunch', 'game', 'custom'];
    if (!in_array($kind, $allowed, true)) {
        $kind = 'custom';
    }
    if ($title === '') {
        flash('Give the activity a title.', 'error');
        redirect(url('/admin/activities'));
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO special_activities (creator_id, kind, title, message) VALUES (?, ?, ?, ?)'
        );
        $ins->execute([(int) current_user()['id'], $kind, $title, $message]);
        $activityId = (int) $pdo->lastInsertId();

        // Fan out one pending notification per user.
        $pdo->prepare(
            'INSERT INTO notifications (user_id, activity_id)
             SELECT id, ? FROM users'
        )->execute([$activityId]);

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    flash('Broadcast sent to everyone!');
    redirect(url('/admin/activities'));
}
