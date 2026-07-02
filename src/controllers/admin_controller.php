<?php
declare(strict_types=1);

/** The admin panel: manage XP rules, members, announcements and requests. */
function show_admin(): void
{
    require_admin();

    $users = db()->query(
        'SELECT u.id, u.name, u.email, u.role, u.created_at,
                COALESCE(SUM(x.amount), 0) AS xp
         FROM users u
         LEFT JOIN xp_events x ON x.user_id = u.id
         GROUP BY u.id
         ORDER BY u.name ASC'
    )->fetchAll();

    $announcements = db()->query(
        'SELECT a.*, u.name AS author FROM announcements a
         JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC'
    )->fetchAll();

    $requests = db()->query(
        "SELECT hr.*, ru.name AS requester_name, hu.name AS helper_name
         FROM help_requests hr
         JOIN users ru ON ru.id = hr.requester_id
         LEFT JOIN users hu ON hu.id = hr.helper_id
         ORDER BY hr.created_at DESC"
    )->fetchAll();

    // Recent chat messages for moderation (newest first).
    $chatMessages = db()->query(
        'SELECT m.id, m.body, m.created_at, u.name AS author
         FROM chat_messages m
         JOIN users u ON u.id = m.user_id
         ORDER BY m.id DESC LIMIT 30'
    )->fetchAll();

    $tiers      = xp_tiers();
    $adminCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    view('admin/index', compact('users', 'announcements', 'requests', 'chatMessages', 'tiers', 'adminCount'), 'Admin');
}

/* ---------------- XP reward rules ---------------- */

function admin_update_xp_rules(): void
{
    require_admin();
    csrf_verify();

    foreach (['simple', 'medium', 'problem', 'teaching'] as $tier) {
        $val = (int) ($_POST[$tier] ?? 0);
        setting_set('xp_' . $tier, (string) max(0, $val));
    }
    flash('XP reward amounts updated.');
    redirect(url('/admin'));
}

/* ---------------- Members ---------------- */

function admin_adjust_xp(): void
{
    require_admin();
    csrf_verify();

    $uid    = (int) ($_POST['user_id'] ?? 0);
    $amount = (int) ($_POST['amount'] ?? 0);
    $reason = post('reason', 'Admin adjustment');

    if (!user_exists($uid) || $amount === 0) {
        flash('Pick a member and a non-zero amount.', 'error');
        redirect(url('/admin'));
    }
    award_xp($uid, $amount, 'Admin: ' . $reason);
    flash("Adjusted XP by {$amount}.");
    redirect(url('/admin'));
}

function admin_set_role(): void
{
    require_admin();
    csrf_verify();

    $uid  = (int) ($_POST['user_id'] ?? 0);
    $role = post('role');
    if (!in_array($role, ['member', 'admin'], true) || !user_exists($uid)) {
        flash('Invalid request.', 'error');
        redirect(url('/admin'));
    }

    // Never leave the space without an admin.
    if ($role === 'member' && is_last_admin($uid)) {
        flash("You can't demote the last admin.", 'error');
        redirect(url('/admin'));
    }

    $stmt = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
    $stmt->execute([$role, $uid]);
    flash('Role updated.');
    redirect(url('/admin'));
}

function admin_reset_password(): void
{
    require_admin();
    csrf_verify();

    $uid = (int) ($_POST['user_id'] ?? 0);
    $pw  = post('password');
    if (!user_exists($uid)) {
        flash('User not found.', 'error');
        redirect(url('/admin'));
    }
    if (strlen($pw) < 8) {
        flash('New password must be at least 8 characters.', 'error');
        redirect(url('/admin'));
    }
    $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
    flash('Password reset.');
    redirect(url('/admin'));
}

function admin_delete_user(): void
{
    require_admin();
    csrf_verify();

    $uid = (int) ($_POST['user_id'] ?? 0);
    if (!user_exists($uid)) {
        flash('User not found.', 'error');
        redirect(url('/admin'));
    }
    if ($uid === (int) current_user()['id']) {
        flash("You can't delete your own account here.", 'error');
        redirect(url('/admin'));
    }
    if (is_last_admin($uid)) {
        flash("You can't delete the last admin.", 'error');
        redirect(url('/admin'));
    }

    // Clear every reference to the user, then remove them (foreign keys are on).
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM xp_events WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM announcements WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM special_activities WHERE creator_id = ?')->execute([$uid]);
        $pdo->prepare('UPDATE help_requests SET helper_id = NULL WHERE helper_id = ?')->execute([$uid]);
        // Detach XP awards tied to this user's requests before deleting them.
        $pdo->prepare(
            'UPDATE xp_events SET request_id = NULL WHERE request_id IN
             (SELECT id FROM help_requests WHERE requester_id = ?)'
        )->execute([$uid]);
        $pdo->prepare('DELETE FROM help_requests WHERE requester_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    flash('Member deleted.');
    redirect(url('/admin'));
}

/* ---------------- Announcements ---------------- */

function admin_update_announcement(): void
{
    require_admin();
    csrf_verify();

    $id    = (int) ($_POST['id'] ?? 0);
    $title = post('title');
    $body  = post('body');
    if ($title === '' || $body === '') {
        flash('Title and body are required.', 'error');
        redirect(url('/admin'));
    }
    $stmt = db()->prepare('UPDATE announcements SET title = ?, body = ? WHERE id = ?');
    $stmt->execute([$title, $body, $id]);
    flash('Soot post updated.');
    redirect(url('/admin'));
}

function admin_delete_announcement(): void
{
    require_admin();
    csrf_verify();
    $id = (int) ($_POST['id'] ?? 0);
    db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
    flash('Soot post deleted.');
    redirect(url('/admin'));
}

/* ---------------- Requests ---------------- */

function admin_update_request(): void
{
    require_admin();
    csrf_verify();

    $id     = (int) ($_POST['id'] ?? 0);
    $title  = post('title');
    $desc   = post('description');
    $status = post('status');
    if ($title === '' || $desc === '') {
        flash('Title and description are required.', 'error');
        redirect(url('/admin'));
    }
    if (!in_array($status, ['open', 'claimed', 'fulfilled', 'cancelled'], true)) {
        flash('Invalid status.', 'error');
        redirect(url('/admin'));
    }
    $stmt = db()->prepare(
        'UPDATE help_requests SET title = ?, description = ?, status = ? WHERE id = ?'
    );
    $stmt->execute([$title, $desc, $status, $id]);
    flash('Request updated.');
    redirect(url('/admin'));
}

function admin_delete_request(): void
{
    require_admin();
    csrf_verify();

    $id  = (int) ($_POST['id'] ?? 0);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Detach any XP awards that point at this request, then delete it.
        $pdo->prepare('UPDATE xp_events SET request_id = NULL WHERE request_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM help_requests WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    flash('Request deleted.');
    redirect(url('/admin'));
}

/* ---------------- Chat moderation ---------------- */

function admin_delete_chat_message(): void
{
    require_admin();
    csrf_verify();
    $id = (int) ($_POST['id'] ?? 0);
    db()->prepare('DELETE FROM chat_messages WHERE id = ?')->execute([$id]);
    flash('Message deleted.');
    redirect(url('/admin'));
}

/* ---------------- small helpers ---------------- */

function user_exists(int $id): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/** True if this user is an admin AND the only one. */
function is_last_admin(int $id): bool
{
    $stmt = db()->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() !== 'admin') {
        return false;
    }
    $count = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    return $count <= 1;
}
