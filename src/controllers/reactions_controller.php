<?php
declare(strict_types=1);

/**
 * Generic like/dislike for marketplace listings and announcements.
 *
 * Storage is one row per (user, target) in `reactions` with value +1/-1, so a
 * user can hold at most one stance. Clicking the same stance again toggles it
 * off. Liking someone else's listing awards that listing's owner a little XP.
 */

const XP_LISTING_LIKE = 2;

/** target_type => [table, owner_column] the reaction may point at. */
const REACTION_TARGETS = [
    'listing'      => ['marketplace_listings', 'user_id'],
    'announcement' => ['announcements',        'user_id'],
];

function react(): void
{
    require_login();
    csrf_verify();

    $uid   = (int) current_user()['id'];
    $type  = post('target_type');
    $tid   = (int) ($_POST['target_id'] ?? 0);
    $value = (int) ($_POST['value'] ?? 0);
    $ajax  = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    // Where to send a non-JS client back to (guard against open redirects).
    $return = post('return', '/marketplace');
    if ($return === '' || $return[0] !== '/') {
        $return = '/marketplace';
    }
    $back = url($return) . '#' . $type . '-' . $tid;

    $fail = function (string $msg, int $code) use ($ajax, $back): void {
        if ($ajax) {
            json_out(['ok' => false, 'error' => $msg], $code);
        }
        flash('Could not register your reaction.', 'error');
        redirect($back);
    };

    if (!isset(REACTION_TARGETS[$type]) || !in_array($value, [1, -1], true) || $tid <= 0) {
        $fail('bad request', 422);
    }

    // Confirm the target exists and learn its owner (for the XP award).
    [$table, $ownerCol] = REACTION_TARGETS[$type];
    $stmt = db()->prepare("SELECT {$ownerCol} FROM {$table} WHERE id = ?");
    $stmt->execute([$tid]);
    $owner = $stmt->fetchColumn();
    if ($owner === false) {
        $fail('not found', 404);
    }
    $owner = (int) $owner;

    // Current stance: -1, 0 (none), or 1. Re-clicking the same one clears it.
    $cur = db()->prepare(
        'SELECT value FROM reactions WHERE user_id = ? AND target_type = ? AND target_id = ?'
    );
    $cur->execute([$uid, $type, $tid]);
    $prev = $cur->fetchColumn();
    $prev = ($prev === false) ? 0 : (int) $prev;

    $new = ($prev === $value) ? 0 : $value;

    if ($new === 0) {
        db()->prepare('DELETE FROM reactions WHERE user_id = ? AND target_type = ? AND target_id = ?')
            ->execute([$uid, $type, $tid]);
    } elseif ($prev === 0) {
        db()->prepare('INSERT INTO reactions (user_id, target_type, target_id, value) VALUES (?, ?, ?, ?)')
            ->execute([$uid, $type, $tid, $new]);
    } else {
        db()->prepare('UPDATE reactions SET value = ? WHERE user_id = ? AND target_type = ? AND target_id = ?')
            ->execute([$new, $uid, $type, $tid]);
    }

    // Reward the listing owner when a like is newly given (not for self-likes).
    if ($type === 'listing' && $new === 1 && $prev !== 1 && $owner !== $uid) {
        award_xp($owner, XP_LISTING_LIKE, 'Marketplace listing liked');
    }

    if ($ajax) {
        $r = reaction_map($type, [$tid], $uid)[$tid] ?? ['likes' => 0, 'dislikes' => 0, 'mine' => 0];
        json_out(['ok' => true] + $r);
    }
    redirect($back);
}

/**
 * Aggregate reactions for a set of target ids.
 *
 * Returns id => ['likes'=>int, 'dislikes'=>int, 'mine'=>-1|0|1]. Because there
 * is at most one row per user per target, SUM over the current user's rows
 * yields their own stance directly.
 */
function reaction_map(string $type, array $ids, int $uid): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $stmt = db()->prepare(
        "SELECT target_id,
                COALESCE(SUM(CASE WHEN value = 1  THEN 1 ELSE 0 END), 0) AS likes,
                COALESCE(SUM(CASE WHEN value = -1 THEN 1 ELSE 0 END), 0) AS dislikes,
                COALESCE(SUM(CASE WHEN user_id = ? THEN value END), 0)   AS mine
         FROM reactions
         WHERE target_type = ? AND target_id IN ($ph)
         GROUP BY target_id"
    );
    $stmt->execute([$uid, $type, ...$ids]);

    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(int) $row['target_id']] = [
            'likes'    => (int) $row['likes'],
            'dislikes' => (int) $row['dislikes'],
            'mine'     => (int) $row['mine'],
        ];
    }
    return $out;
}
