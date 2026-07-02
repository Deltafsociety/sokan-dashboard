<?php
declare(strict_types=1);

/**
 * Vote section: lightweight polls. Anyone can create a poll with 2-6 options;
 * every user gets exactly one vote per poll (enforced by a UNIQUE constraint).
 * Creating a poll and casting a vote each award a little XP.
 */

const XP_POLL_CREATE   = 5;
const XP_POLL_VOTE     = 2;
const POLL_MIN_OPTIONS = 2;
const POLL_MAX_OPTIONS = 6;

function show_polls(): void
{
    require_login();
    $uid = (int) current_user()['id'];

    $polls = db()->query(
        'SELECT p.id, p.question, p.created_at, p.user_id, u.name AS author
         FROM polls p
         JOIN users u ON u.id = p.user_id
         ORDER BY p.id DESC'
    )->fetchAll();

    $optStmt  = db()->prepare(
        'SELECT o.id, o.label, COUNT(v.id) AS votes
         FROM poll_options o
         LEFT JOIN poll_votes v ON v.option_id = o.id
         WHERE o.poll_id = ?
         GROUP BY o.id
         ORDER BY o.id ASC'
    );
    $mineStmt = db()->prepare('SELECT option_id FROM poll_votes WHERE poll_id = ? AND user_id = ?');

    foreach ($polls as &$p) {
        $optStmt->execute([$p['id']]);
        $options = $optStmt->fetchAll();

        $mineStmt->execute([$p['id'], $uid]);
        $mine = $mineStmt->fetchColumn();

        $p['options']  = $options;
        $p['total']    = array_sum(array_map(static fn($o) => (int) $o['votes'], $options));
        $p['my_vote']  = $mine === false ? null : (int) $mine;
        $p['is_owner'] = (int) $p['user_id'] === $uid;
    }
    unset($p);

    view('vote/index', compact('polls'), 'Vote');
}

function create_poll(): void
{
    require_login();
    csrf_verify();

    $question = post('question');

    // Collect non-empty option labels, de-duplicated, capped.
    $raw = $_POST['options'] ?? [];
    $options = [];
    if (is_array($raw)) {
        foreach ($raw as $label) {
            $label = is_string($label) ? trim($label) : '';
            if ($label !== '' && !in_array($label, $options, true)) {
                $options[] = $label;
            }
        }
    }
    $options = array_slice($options, 0, POLL_MAX_OPTIONS);

    if ($question === '') {
        flash('Ask a question for your poll.', 'error');
        redirect(url('/vote'));
    }
    if (count($options) < POLL_MIN_OPTIONS) {
        flash('Add at least ' . POLL_MIN_OPTIONS . ' options.', 'error');
        redirect(url('/vote'));
    }

    $uid = (int) current_user()['id'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO polls (user_id, question) VALUES (?, ?)')
            ->execute([$uid, $question]);
        $pollId = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO poll_options (poll_id, label) VALUES (?, ?)');
        foreach ($options as $label) {
            $ins->execute([$pollId, $label]);
        }

        award_xp($uid, XP_POLL_CREATE, 'Created a poll');
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    flash('Poll created. (+' . XP_POLL_CREATE . ' XP)');
    redirect(url('/vote'));
}

function cast_vote(): void
{
    require_login();
    csrf_verify();

    $uid      = (int) current_user()['id'];
    $pollId   = (int) ($_POST['poll_id'] ?? 0);
    $optionId = (int) ($_POST['option_id'] ?? 0);

    // The option must exist and belong to the named poll.
    $chk = db()->prepare('SELECT 1 FROM poll_options WHERE id = ? AND poll_id = ?');
    $chk->execute([$optionId, $pollId]);
    if (!$chk->fetchColumn()) {
        flash('Invalid option.', 'error');
        redirect(url('/vote'));
    }

    // Reject a second vote up front; the UNIQUE index is the real guard.
    $already = db()->prepare('SELECT 1 FROM poll_votes WHERE poll_id = ? AND user_id = ?');
    $already->execute([$pollId, $uid]);
    if ($already->fetchColumn()) {
        flash('You already voted in this poll.', 'error');
        redirect(url('/vote'));
    }

    try {
        db()->prepare(
            'INSERT INTO poll_votes (poll_id, option_id, user_id) VALUES (?, ?, ?)'
        )->execute([$pollId, $optionId, $uid]);
    } catch (PDOException $ex) {
        // Lost a race against the UNIQUE constraint — treat as already voted.
        flash('You already voted in this poll.', 'error');
        redirect(url('/vote'));
    }

    award_xp($uid, XP_POLL_VOTE, 'Voted in a poll');
    flash('Vote counted. (+' . XP_POLL_VOTE . ' XP)');
    redirect(url('/vote'));
}
