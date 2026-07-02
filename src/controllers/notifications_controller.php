<?php
declare(strict_types=1);

/**
 * JSON endpoint the front-end polls. Returns unseen (not-yet-popped) pending
 * notifications for the current user and marks them as seen so they only pop
 * once. The Accept/Decline choice is a separate action.
 */
function poll_notifications(): void
{
    require_login();
    $uid = (int) current_user()['id'];

    $stmt = db()->prepare(
        "SELECT n.id, sa.kind, sa.title, sa.message, u.name AS creator
         FROM notifications n
         JOIN special_activities sa ON sa.id = n.activity_id
         JOIN users u ON u.id = sa.creator_id
         WHERE n.user_id = ? AND n.seen = 0 AND n.response = 'pending'
         ORDER BY n.created_at ASC"
    );
    $stmt->execute([$uid]);
    $items = $stmt->fetchAll();

    if ($items) {
        $ids = array_column($items, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $mark = db()->prepare(
            "UPDATE notifications SET seen = 1 WHERE id IN ($placeholders) AND user_id = ?"
        );
        $mark->execute([...$ids, $uid]);
    }

    json_out(['notifications' => $items]);
}

/** Record the user's accept/decline choice for one notification. */
function respond_notification(): void
{
    require_login();
    csrf_verify();

    $uid    = (int) current_user()['id'];
    $id     = (int) ($_POST['id'] ?? 0);
    $answer = post('response');

    if (!in_array($answer, ['accepted', 'declined'], true)) {
        json_out(['ok' => false, 'error' => 'bad response'], 422);
    }

    $stmt = db()->prepare(
        "UPDATE notifications SET response = ?, seen = 1
         WHERE id = ? AND user_id = ? AND response = 'pending'"
    );
    $stmt->execute([$answer, $id, $uid]);

    json_out(['ok' => true]);
}
