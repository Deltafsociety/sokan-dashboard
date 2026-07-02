<?php
declare(strict_types=1);

/**
 * Single global chatroom. The page renders the recent backlog server-side, then
 * app.js polls poll_chat() for anything newer (id-based, like notifications).
 */

const CHAT_BACKLOG   = 50;    // messages rendered on initial page load
const CHAT_MAX_CHARS = 1000;  // per-message length cap

function show_chat(): void
{
    require_login();

    // Newest CHAT_BACKLOG rows, then flipped to chronological order for display.
    $stmt = db()->prepare(
        'SELECT m.id, m.body, m.created_at, m.user_id, u.name AS author
         FROM chat_messages m
         JOIN users u ON u.id = m.user_id
         ORDER BY m.id DESC
         LIMIT ?'
    );
    $stmt->execute([CHAT_BACKLOG]);
    $messages = array_reverse($stmt->fetchAll());

    view('chat', compact('messages'), 'Chat');
}

/**
 * Accept a new message. Works both as a plain form POST (redirects back) and as
 * a fetch() call from app.js (returns JSON). We detect the latter via the
 * X-Requested-With header the client sets.
 */
function post_chat_message(): void
{
    require_login();
    csrf_verify();

    $body  = post('body');
    $ajax  = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    if ($body === '') {
        if ($ajax) {
            json_out(['ok' => false, 'error' => 'empty'], 422);
        }
        flash('Message cannot be empty.', 'error');
        redirect(url('/chat'));
    }
    if (mb_strlen($body) > CHAT_MAX_CHARS) {
        $body = mb_substr($body, 0, CHAT_MAX_CHARS);
    }

    $stmt = db()->prepare('INSERT INTO chat_messages (user_id, body) VALUES (?, ?)');
    $stmt->execute([(int) current_user()['id'], $body]);

    if ($ajax) {
        json_out(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }
    redirect(url('/chat'));
}

/**
 * JSON endpoint the front-end polls. Returns messages newer than ?after=<id>
 * so the client can append only what it hasn't seen.
 */
function poll_chat(): void
{
    require_login();

    $after = (int) ($_GET['after'] ?? 0);

    $stmt = db()->prepare(
        'SELECT m.id, m.body, m.created_at, m.user_id, u.name AS author
         FROM chat_messages m
         JOIN users u ON u.id = m.user_id
         WHERE m.id > ?
         ORDER BY m.id ASC
         LIMIT 200'
    );
    $stmt->execute([$after]);

    json_out([
        'messages' => $stmt->fetchAll(),
        'me'       => (int) current_user()['id'],
    ]);
}
